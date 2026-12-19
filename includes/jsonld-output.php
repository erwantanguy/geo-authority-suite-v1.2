<?php
/**
 * GEO Authority Suite - JSON-LD Output
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', function () {
    geo_register_all_entities();
}, 5);

add_action('wp_head', function () {
    geo_output_jsonld();
}, 999);

function geo_register_all_entities() {
    $entities = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ]);

    foreach ($entities as $entity) {
        $entity_data = geo_build_entity_schema($entity);
        if ($entity_data) {
            geo_register_entity_locked($entity_data);
        }
    }
}

function geo_build_entity_schema($entity) {
    $post_id = $entity->ID;

    $types = wp_get_post_terms($post_id, 'entity_type');
    if (!$types || is_wp_error($types)) {
        $type = 'Thing';
    } else {
        $type = $types[0]->name;
    }

    if (in_array(strtolower($type), ['worksfor', 'memberof'])) {
        return null;
    }

    $canonical = get_post_meta($post_id, '_entity_canonical', true);
    $name = !empty($canonical) ? $canonical : get_the_title($entity);
    $description = wp_strip_all_tags($entity->post_content);
    $url = get_post_meta($post_id, '_entity_url', true);

    $id = geo_entity_id($type, sanitize_title($name));

    $schema = [
        '@type' => $type,
        '@id'   => $id,
        'name'  => $name,
    ];

    if (!empty($description)) {
        $schema['description'] = $description;
    }

    if (!empty($url)) {
        $schema['url'] = $url;
    }

    $image = get_post_meta($post_id, '_entity_image', true);
    if (empty($image) && has_post_thumbnail($post_id)) {
        $image = get_the_post_thumbnail_url($post_id, 'full');
    }
    if (!empty($image)) {
        $schema['image'] = $image;
        if ($type === 'Organization' || $type === 'LocalBusiness') {
            $schema['logo'] = $image;
        }
    }

    $synonyms = get_post_meta($post_id, '_entity_synonyms', true);
    if (!empty($synonyms)) {
        $synonyms_array = array_filter(array_map('trim', explode(',', $synonyms)));
        if (!empty($synonyms_array)) {
            $schema['alternateName'] = count($synonyms_array) === 1 ? $synonyms_array[0] : $synonyms_array;
        }
    }

    $same_as = get_post_meta($post_id, '_entity_same_as', true);
    if (!empty($same_as)) {
        $same_as_array = array_filter(array_map('trim', explode("\n", $same_as)));
        if (!empty($same_as_array)) {
            $schema['sameAs'] = $same_as_array;
        }
    }

    switch ($type) {
        case 'Person':
            $schema = geo_add_person_entity_properties($schema, $post_id);
            break;

        case 'Organization':
        case 'LocalBusiness':
        case 'ProfessionalService':
        case 'Restaurant':
        case 'Store':
            $schema = geo_add_organization_entity_properties($schema, $post_id);
            break;

        case 'Service':
            $schema = geo_add_service_entity_properties($schema, $post_id);
            break;

        case 'CreativeWork':
        case 'Article':
        case 'Book':
        case 'VideoObject':
        case 'Course':
        case 'SoftwareApplication':
            $schema = geo_add_creativework_entity_properties($schema, $post_id);
            break;
    }

    return $schema;
}

/**
 * Determine si un type est un CreativeWork ou un de ses sous-types.
 *
 * @param string $type Type Schema.org.
 * @return bool
 */
function geo_is_creative_work_type(string $type): bool {
    return in_array($type, ['CreativeWork', 'Article', 'Book', 'VideoObject', 'Course', 'SoftwareApplication'], true);
}

/**
 * Extrait les lignes non vides d'un champ textarea (trim + reindex).
 *
 * @param string $raw Valeur brute du textarea.
 * @return array
 */
function geo_cw_parse_lines($raw) {
    $lines = array_filter(array_map('trim', explode("\n", (string) $raw)));
    return array_values($lines);
}

/**
 * Proprietes specifiques aux entites CreativeWork et sous-types.
 *
 * Proprietes conformes a la documentation officielle schema.org :
 * https://schema.org/CreativeWork
 *
 * @param array $schema  Schema en construction.
 * @param int   $post_id ID de l'entite.
 * @return array
 */
function geo_add_creativework_entity_properties($schema, $post_id) {

    // author : liaison vers une entite Person (EEAT)
    $author = get_post_meta($post_id, '_entity_cw_author', true);
    if (!empty($author)) {
        $person_post = get_post($author);
        if ($person_post && $person_post->post_type === 'entity') {
            $p_name = get_post_meta($person_post->ID, '_entity_canonical', true);
            if (empty($p_name)) {
                $p_name = get_the_title($person_post);
            }
            $schema['author'] = [
                '@id' => geo_entity_id('Person', sanitize_title($p_name)),
            ];
        }
    }

    // author : nom libre (personne de passage, sans entite)
    if (empty($schema['author'])) {
        $author_name = get_post_meta($post_id, '_entity_cw_author_name', true);
        if (!empty($author_name)) {
            $schema['author'] = [
                '@type' => 'Person',
                'name'  => $author_name,
            ];
        }
    }

    // creator : alternative a author (Person ou Organization)
    $creator = get_post_meta($post_id, '_entity_cw_creator', true);
    if (!empty($creator)) {
        $creator_post = get_post($creator);
        if ($creator_post && $creator_post->post_type === 'entity') {
            $c_types = wp_get_post_terms($creator_post->ID, 'entity_type');
            $c_type = $c_types && !is_wp_error($c_types) ? $c_types[0]->name : 'Person';
            $c_name = get_post_meta($creator_post->ID, '_entity_canonical', true);
            if (empty($c_name)) {
                $c_name = get_the_title($creator_post);
            }
            $schema['creator'] = [
                '@id' => geo_entity_id($c_type, sanitize_title($c_name)),
            ];
        }
    }

    // publisher : liaison vers une entite Organization
    $publisher = get_post_meta($post_id, '_entity_cw_publisher', true);
    if (!empty($publisher)) {
        if ($publisher === 'main_organization') {
            $schema['publisher'] = [
                '@id' => geo_entity_id('organization'),
            ];
        } else {
            $org_post = get_post($publisher);
            if ($org_post && $org_post->post_type === 'entity') {
                $o_name = get_the_title($org_post);
                $schema['publisher'] = [
                    '@id' => geo_entity_id('organization', sanitize_title($o_name)),
                ];
            }
        }
    }

    // about : sujet de l'oeuvre (Thing nomme)
    $about = get_post_meta($post_id, '_entity_cw_about', true);
    if (!empty($about)) {
        $schema['about'] = [
            '@type' => 'Thing',
            'name'  => $about,
        ];
    }

    // director : entite Person (reference @id) ou nom libre
    $director = get_post_meta($post_id, '_entity_cw_director', true);
    if (!empty($director)) {
        $director_post = get_post($director);
        if ($director_post && $director_post->post_type === 'entity') {
            $d_name = get_post_meta($director_post->ID, '_entity_canonical', true);
            if (empty($d_name)) {
                $d_name = get_the_title($director_post);
            }
            $schema['director'] = [
                '@id' => geo_entity_id('Person', sanitize_title($d_name)),
            ];
        }
    }
    if (empty($schema['director'])) {
        $director_name = get_post_meta($post_id, '_entity_cw_director_name', true);
        if (!empty($director_name)) {
            $schema['director'] = [
                '@type' => 'Person',
                'name'  => $director_name,
            ];
        }
    }

    // productionCompany : liaison vers une entite Organization
    $production = get_post_meta($post_id, '_entity_cw_production_company', true);
    if (!empty($production)) {
        if ($production === 'main_organization') {
            $schema['productionCompany'] = [
                '@id' => geo_entity_id('organization'),
            ];
        } else {
            $prod_post = get_post($production);
            if ($prod_post && $prod_post->post_type === 'entity') {
                $schema['productionCompany'] = [
                    '@id' => geo_entity_id('organization', sanitize_title(get_the_title($prod_post))),
                ];
            }
        }
    }

    // genre
    $genre = get_post_meta($post_id, '_entity_cw_genre', true);
    if (!empty($genre)) {
        $schema['genre'] = $genre;
    }

    // alternativeHeadline
    $alt_headline = get_post_meta($post_id, '_entity_cw_alternative_headline', true);
    if (!empty($alt_headline)) {
        $schema['alternativeHeadline'] = $alt_headline;
    }

    // timeRequired (ISO 8601)
    $time_required = get_post_meta($post_id, '_entity_cw_time_required', true);
    if (!empty($time_required)) {
        $schema['timeRequired'] = $time_required;
    }

    // musicBy : nom libre (Person nommee)
    $music_by = get_post_meta($post_id, '_entity_cw_music_by', true);
    if (!empty($music_by)) {
        $schema['musicBy'] = [
            '@type' => 'Person',
            'name'  => $music_by,
        ];
    }

    // actor : liste de noms libres (un par ligne)
    $actors_raw = get_post_meta($post_id, '_entity_cw_actors', true);
    if (!empty($actors_raw)) {
        $actors = [];
        foreach (geo_cw_parse_lines($actors_raw) as $line) {
            $actors[] = [
                '@type' => 'Person',
                'name'  => $line,
            ];
        }
        if (!empty($actors)) {
            $schema['actor'] = $actors;
        }
    }

    // contributor : "Nom | Role" par ligne (Person nommee)
    $contributors_raw = get_post_meta($post_id, '_entity_cw_contributors', true);
    if (!empty($contributors_raw)) {
        $contributors = [];
        foreach (geo_cw_parse_lines($contributors_raw) as $line) {
            [$name, $role] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($name === '') {
                continue;
            }
            $contributor = [
                '@type' => 'Person',
                'name'  => $name,
            ];
            if ($role !== '') {
                $contributor['description'] = $role;
            }
            $contributors[] = $contributor;
        }
        if (!empty($contributors)) {
            $schema['contributor'] = $contributors;
        }
    }

    // sponsor : "Nom | Region" par ligne (PerformingGroup nommee)
    $sponsors_raw = get_post_meta($post_id, '_entity_cw_sponsors', true);
    if (!empty($sponsors_raw)) {
        $sponsors = [];
        foreach (geo_cw_parse_lines($sponsors_raw) as $line) {
            [$name, $region] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($name === '') {
                continue;
            }
            $sponsor = [
                '@type' => 'PerformingGroup',
                'name'  => $name,
            ];
            if ($region !== '') {
                $sponsor['address'] = [
                    '@type'        => 'PostalAddress',
                    'addressRegion' => $region,
                ];
            }
            $sponsors[] = $sponsor;
        }
        if (!empty($sponsors)) {
            $schema['sponsor'] = $sponsors;
        }
    }

    // headline : specifique a Article
    if (($schema['@type'] ?? '') === 'Article') {
        $headline = get_post_meta($post_id, '_entity_cw_headline', true);
        if (!empty($headline)) {
            $schema['headline'] = $headline;
        }
    }

    // datePublished / dateModified : fraicheur (EEAT)
    $date_published = get_post_meta($post_id, '_entity_cw_date_published', true);
    if (!empty($date_published)) {
        $schema['datePublished'] = $date_published;
    }

    $date_modified = get_post_meta($post_id, '_entity_cw_date_modified', true);
    if (!empty($date_modified)) {
        $schema['dateModified'] = $date_modified;
    }

    // inLanguage
    $language = get_post_meta($post_id, '_entity_cw_language', true);
    if (!empty($language)) {
        $schema['inLanguage'] = $language;
    }

    // license
    $license = get_post_meta($post_id, '_entity_cw_license', true);
    if (!empty($license)) {
        $schema['license'] = $license;
    }

    // keywords
    $keywords = get_post_meta($post_id, '_entity_cw_keywords', true);
    if (!empty($keywords)) {
        $kw = array_filter(array_map('trim', explode(',', $keywords)));
        if (!empty($kw)) {
            $schema['keywords'] = implode(', ', $kw);
        }
    }

    // isAccessibleForFree : important pour les IA
    $free = get_post_meta($post_id, '_entity_cw_free', true);
    if ($free === '1') {
        $schema['isAccessibleForFree'] = true;
    }

    // encoding : media associe (MediaObject)
    $encoding = get_post_meta($post_id, '_entity_cw_encoding', true);
    if (!empty($encoding)) {
        $schema['encoding'] = [
            '@type'     => 'MediaObject',
            'contentUrl' => $encoding,
        ];
    }

    // thumbnailUrl : utile pour VideoObject / Article
    $thumbnail = get_post_meta($post_id, '_entity_cw_thumbnail', true);
    if (!empty($thumbnail)) {
        $schema['thumbnailUrl'] = $thumbnail;
    }

    return $schema;
}

function geo_add_person_entity_properties($schema, $post_id) {
    $job_title = get_post_meta($post_id, '_entity_job_title', true);
    if (!empty($job_title)) {
        $titles = array_filter(array_map('trim', explode(',', $job_title)));
        if (count($titles) > 1) {
            $schema['jobTitle'] = $titles;
        } else {
            $schema['jobTitle'] = $job_title;
        }
    }

    // knowsAbout : thematiques maitrisees (pas des variantes de nom)
    $knows_about = get_post_meta($post_id, '_entity_knows_about', true);
    if (!empty($knows_about)) {
        $topics = array_values(array_filter(array_map('trim', explode(',', $knows_about))));
        if (!empty($topics)) {
            $schema['knowsAbout'] = count($topics) === 1 ? $topics[0] : $topics;
        }
    }

    $email = get_post_meta($post_id, '_entity_email', true);
    if (!empty($email)) {
        $schema['email'] = $email;
    }

    $telephone = get_post_meta($post_id, '_entity_telephone', true);
    if (!empty($telephone)) {
        $schema['telephone'] = $telephone;
    }

    $home_location = get_post_meta($post_id, '_entity_home_location', true);
    if (!empty($home_location)) {
        $address_postal = get_post_meta($post_id, '_entity_address_postal', true);
        $address_country = get_post_meta($post_id, '_entity_address_country', true);

        $schema['homeLocation'] = [
            '@type'   => 'Place',
            'address' => [
                '@type'           => 'PostalAddress',
                'addressLocality' => $home_location,
            ],
        ];

        if (!empty($address_postal)) {
            $schema['homeLocation']['address']['postalCode'] = $address_postal;
        }

        if (!empty($address_country)) {
            $schema['homeLocation']['address']['addressCountry'] = $address_country;
        } else {
            $schema['homeLocation']['address']['addressCountry'] = 'FR';
        }
    }

    $works_for = get_post_meta($post_id, '_entity_works_for', true);
    if (!empty($works_for)) {
        if ($works_for === 'main_organization') {
            $schema['worksFor'] = [
                '@id' => geo_entity_id('organization'),
            ];
        } else {
            $org_post = get_post($works_for);
            if ($org_post && $org_post->post_type === 'entity') {
                $org_name = get_the_title($org_post);
                $schema['worksFor'] = [
                    '@id' => geo_entity_id('organization', sanitize_title($org_name)),
                ];
            }
        }
    }

    $member_of = get_post_meta($post_id, '_entity_member_of', true);
    if (!empty($member_of)) {
        if ($member_of === 'main_organization') {
            $schema['memberOf'] = [
                '@id' => geo_entity_id('organization'),
            ];
        } else {
            $org_post = get_post($member_of);
            if ($org_post && $org_post->post_type === 'entity') {
                $org_name = get_the_title($org_post);
                $schema['memberOf'] = [
                    '@id' => geo_entity_id('organization', sanitize_title($org_name)),
                ];
            }
        }
    }

    return $schema;
}

function geo_add_organization_entity_properties($schema, $post_id) {
    $email = get_post_meta($post_id, '_entity_email', true);
    if (!empty($email)) {
        $schema['email'] = $email;
    }

    $telephone = get_post_meta($post_id, '_entity_telephone', true);
    if (!empty($telephone)) {
        $schema['telephone'] = $telephone;
    }

    $street = get_post_meta($post_id, '_entity_address_street', true);
    $city = get_post_meta($post_id, '_entity_address_city', true);
    $postal = get_post_meta($post_id, '_entity_address_postal', true);
    $country = get_post_meta($post_id, '_entity_address_country', true);

    if (!empty($street) || !empty($city)) {
        $address = ['@type' => 'PostalAddress'];
        if (!empty($street)) $address['streetAddress'] = $street;
        if (!empty($city)) $address['addressLocality'] = $city;
        if (!empty($postal)) $address['postalCode'] = $postal;
        if (!empty($country)) $address['addressCountry'] = $country;
        $schema['address'] = $address;
    }

    if (in_array($schema['@type'] ?? '', ['LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'], true)) {
        $latitude = get_post_meta($post_id, '_entity_latitude', true);
        $longitude = get_post_meta($post_id, '_entity_longitude', true);
        if (is_numeric($latitude) && is_numeric($longitude)
            && (float) $latitude >= -90 && (float) $latitude <= 90
            && (float) $longitude >= -180 && (float) $longitude <= 180) {
            $schema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        }

        $hours = get_post_meta($post_id, '_entity_opening_hours', true);
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $opening_hours = [];
        if (is_array($hours)) {
            foreach ($days as $day) {
                if (empty($hours[$day]) || !is_array($hours[$day])) {
                    continue;
                }
                foreach ($hours[$day] as $slot) {
                    if (!is_array($slot) || !isset($slot['opens'], $slot['closes'])
                        || !is_string($slot['opens']) || !is_string($slot['closes'])
                        || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $slot['opens'])
                        || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $slot['closes'])) {
                        continue;
                    }
                    $opening_hours[] = [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => $day,
                        'opens' => $slot['opens'],
                        'closes' => $slot['closes'],
                    ];
                }
            }
        }
        if (!empty($opening_hours)) {
            $schema['openingHoursSpecification'] = $opening_hours;
        }
    }

    $contact_type = get_post_meta($post_id, '_entity_contact_point_type', true);
    if (!empty($contact_type)) {
        $cp_phone = get_post_meta($post_id, '_entity_contact_point_phone', true);
        $cp_email = get_post_meta($post_id, '_entity_contact_point_email', true);
        $cp_lang = get_post_meta($post_id, '_entity_contact_point_lang', true);

        $contact_point = [
            '@type'       => 'ContactPoint',
            'contactType' => $contact_type,
        ];

        if (!empty($cp_phone)) {
            $contact_point['telephone'] = $cp_phone;
        } elseif (!empty($telephone)) {
            $contact_point['telephone'] = $telephone;
        }

        if (!empty($cp_email)) {
            $contact_point['email'] = $cp_email;
        } elseif (!empty($email)) {
            $contact_point['email'] = $email;
        }

        if (!empty($cp_lang)) {
            $contact_point['availableLanguage'] = $cp_lang;
        }

        $schema['contactPoint'] = $contact_point;
    }

    $area_scope = get_post_meta($post_id, '_entity_area_served_scope', true);
    $area_name = get_post_meta($post_id, '_entity_area_served_name', true);

    if (!empty($area_scope) && !empty($area_name)) {
        $area_type = 'Place';
        switch ($area_scope) {
            case 'City':
                $area_type = 'City';
                break;
            case 'AdministrativeArea':
                $area_type = 'AdministrativeArea';
                break;
            case 'Country':
                $area_type = 'Country';
                break;
            case 'GeoShape':
                $area_type = 'GeoShape';
                break;
        }

        $schema['areaServed'] = [
            '@type' => $area_type,
            'name'  => $area_name,
        ];
    }

    if (in_array($schema['@type'] ?? '', ['LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'], true)) {
        $areas = isset($schema['areaServed']) ? [$schema['areaServed']] : [];
        $cities = preg_split('/\R/u', (string) get_post_meta($post_id, '_entity_area_served_cities', true));
        $seen_cities = [];
        if ($area_scope === 'City' && !empty($area_name)) {
            $seen_cities[] = mb_strtolower(trim($area_name), 'UTF-8');
        }
        foreach ($cities ?: [] as $city_name) {
            $city_name = trim($city_name);
            $city_key = mb_strtolower($city_name, 'UTF-8');
            if ($city_name !== '' && !in_array($city_key, $seen_cities, true)) {
                $areas[] = ['@type' => 'City', 'name' => $city_name];
                $seen_cities[] = $city_key;
            }
        }
        if (!empty($areas)) {
            $schema['areaServed'] = count($areas) === 1 ? $areas[0] : $areas;
        }
    }

    // Génération automatique de hasOfferCatalog à partir des Services liés
    $linked_services = geo_get_services_for_organization($post_id);
    if (!empty($linked_services)) {
        $org_name = isset($schema['name']) ? $schema['name'] : get_the_title($post_id);
        $schema['hasOfferCatalog'] = [
            '@type' => 'OfferCatalog',
            'name'  => sprintf(__('Services de %s', 'geo-authority-suite'), $org_name),
            'itemListElement' => $linked_services,
        ];
    }

    // Génération automatique de founder à partir des Person avec rôle fondateur
    $founders = geo_get_founders_for_organization($post_id);
    if (!empty($founders)) {
        $schema['founder'] = count($founders) === 1 ? $founders[0] : $founders;
    }

    // Génération automatique de employee à partir des Person avec rôle employé
    $employees = geo_get_employees_for_organization($post_id);
    if (!empty($employees)) {
        $schema['employee'] = count($employees) === 1 ? $employees[0] : $employees;
    }

    return $schema;
}

function geo_add_service_entity_properties($schema, $post_id) {
    $provider = get_post_meta($post_id, '_entity_provider', true);

    if (!empty($provider)) {
        if ($provider === 'main_organization') {
            $schema['provider'] = [
                '@id' => geo_entity_id('organization'),
            ];
        } else {
            $org_post = get_post($provider);
            if ($org_post && $org_post->post_type === 'entity') {
                $org_name = get_the_title($org_post);
                $schema['provider'] = [
                    '@id' => geo_entity_id('organization', sanitize_title($org_name)),
                ];
            }
        }
    }

    $area_scope = get_post_meta($post_id, '_entity_area_served_scope', true);
    $area_name = get_post_meta($post_id, '_entity_area_served_name', true);

    if (!empty($area_scope) && !empty($area_name)) {
        $area_type = 'Place';
        switch ($area_scope) {
            case 'City':
                $area_type = 'City';
                break;
            case 'AdministrativeArea':
                $area_type = 'AdministrativeArea';
                break;
            case 'Country':
                $area_type = 'Country';
                break;
            case 'GeoShape':
                $area_type = 'GeoShape';
                break;
        }

        $schema['areaServed'] = [
            '@type' => $area_type,
            'name'  => $area_name,
        ];
    }

    return $schema;
}

function geo_output_jsonld() {
    $entities = geo_get_entities();

    if (empty($entities)) {
        return;
    }

    $graph = [];
    foreach ($entities as $entity) {
        if (isset($entity['@context'])) {
            unset($entity['@context']);
        }
        if (!isset($entity['@type']) || in_array($entity['@type'], ['worksFor', 'memberOf'])) {
            continue;
        }
        $graph[] = $entity;
    }

    if (empty($graph)) {
        return;
    }

    /**
     * Filtre le tableau d'entites avant l'output JSON-LD.
     *
     * Chaque entite est un tableau PHP Schema.org (sans @context).
     * L'enveloppe {"@context": ..., "@graph": [...]} est ajoutees apres ce filtre.
     *
     * @param array $graph Tableau d'entites indexe par @id.
     */
    $graph = apply_filters('geo_jsonld_output', $graph);

    echo "\n" . '<script type="application/ld+json">' . "\n";
    echo wp_json_encode(
        [
            '@context' => 'https://schema.org',
            '@graph'   => array_values($graph),
        ],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    echo "\n" . '</script>' . "\n";
}

add_shortcode('entity', function ($atts) {
    $atts = shortcode_atts([
        'id'      => 0,
        'show'    => 'name',
        'link'    => 'yes',
        'image'   => 'no',
        'display' => 'inline',
    ], $atts);

    $entity_id = intval($atts['id']);
    if (!$entity_id) {
        return '';
    }

    $entity = get_post($entity_id);
    if (!$entity || $entity->post_type !== 'entity') {
        return '';
    }

    $canonical = get_post_meta($entity_id, '_entity_canonical', true);
    $name = !empty($canonical) ? $canonical : get_the_title($entity);
    $url = get_post_meta($entity_id, '_entity_url', true);
    $job_title = get_post_meta($entity_id, '_entity_job_title', true);
    $description = get_post_meta($entity_id, '_entity_description', true);
    $image_url = get_post_meta($entity_id, '_entity_image', true);
    $entity_type = get_post_meta($entity_id, '_entity_type', true);

    $show_link = ($atts['link'] !== 'no' && !empty($url));
    $show_image = ($atts['image'] === 'yes' && !empty($image_url));

    $display_text = $name;
    if ($atts['show'] === 'name+title' && !empty($job_title)) {
        $display_text = $name . ' (' . $job_title . ')';
    } elseif ($atts['show'] === 'full') {
        $parts = [$name];
        if (!empty($job_title)) {
            $parts[] = $job_title;
        }
        if (!empty($description)) {
            $short_desc = wp_trim_words($description, 10, '...');
            $parts[] = $short_desc;
        }
        $display_text = implode(' – ', $parts);
    }

    if ($atts['display'] === 'card') {
        $output = '<div class="entity-card" data-entity-id="' . $entity_id . '">';
        if ($show_image) {
            $output .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($name) . '" class="entity-card-image">';
        }
        $output .= '<div class="entity-card-content">';
        $output .= '<strong class="entity-card-name">' . esc_html($name) . '</strong>';
        if (!empty($job_title)) {
            $output .= '<span class="entity-card-title">' . esc_html($job_title) . '</span>';
        }
        if (!empty($description)) {
            $output .= '<p class="entity-card-description">' . esc_html(wp_trim_words($description, 20, '...')) . '</p>';
        }
        if ($show_link) {
            $output .= '<a href="' . esc_url($url) . '" class="entity-card-link" target="_blank">Voir plus</a>';
        }
        $output .= '</div></div>';
        return $output;
    }

    if ($atts['display'] === 'tooltip') {
        $tooltip_text = '';
        if (!empty($job_title)) {
            $tooltip_text = $job_title;
        }
        if (!empty($description)) {
            $tooltip_text .= ($tooltip_text ? ' – ' : '') . wp_trim_words($description, 15, '...');
        }
        if ($show_link) {
            return sprintf(
                '<a href="%s" class="entity-link entity-tooltip" data-entity-id="%d" title="%s">%s</a>',
                esc_url($url),
                $entity_id,
                esc_attr($tooltip_text),
                esc_html($display_text)
            );
        }
        return sprintf(
            '<span class="entity-mention entity-tooltip" data-entity-id="%d" title="%s">%s</span>',
            $entity_id,
            esc_attr($tooltip_text),
            esc_html($display_text)
        );
    }

    $output = '';
    if ($show_image) {
        $output .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($name) . '" class="entity-inline-image"> ';
    }

    if ($show_link) {
        $output .= sprintf(
            '<a href="%s" class="entity-link" data-entity-id="%d">%s</a>',
            esc_url($url),
            $entity_id,
            esc_html($display_text)
        );
    } else {
        $output .= sprintf(
            '<span class="entity-mention" data-entity-id="%d">%s</span>',
            $entity_id,
            esc_html($display_text)
        );
    }

    return $output;
});

/**
 * Récupère tous les Services liés à une Organization
 * Recherche les Services dont le provider pointe vers cette Organization
 */
function geo_get_services_for_organization($org_post_id) {
    $services = [];
    
    $service_entities = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => 'Service',
            ],
        ],
    ]);
    
    foreach ($service_entities as $service) {
        $provider = get_post_meta($service->ID, '_entity_provider', true);
        
        $is_linked = false;
        
        if ($provider === 'main_organization') {
            $main_org = geo_get_main_organization_id();
            if ($main_org == $org_post_id) {
                $is_linked = true;
            }
        } elseif ($provider == $org_post_id) {
            $is_linked = true;
        }
        
        if ($is_linked) {
            $service_name = get_the_title($service);
            $service_id = geo_entity_id('Service', sanitize_title($service_name));
            $services[] = ['@id' => $service_id];
        }
    }
    
    return $services;
}

/**
 * Récupère l'ID de l'Organization principale (première Organization créée)
 */
function geo_get_main_organization_id() {
    $orgs = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'ASC',
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => ['Organization', 'LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'],
            ],
        ],
    ]);
    
    return !empty($orgs) ? $orgs[0]->ID : null;
}

/**
 * Récupère tous les fondateurs d'une Organization
 * Recherche les Person dont le rôle est "founder" ou "founder_former" et qui travaillent pour cette Organization
 */
function geo_get_founders_for_organization($org_post_id) {
    $founders = [];
    
    $person_entities = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => 'Person',
            ],
        ],
    ]);
    
    foreach ($person_entities as $person) {
        $org_role = get_post_meta($person->ID, '_entity_org_role', true);
        
        if (!in_array($org_role, ['founder', 'founder_former'])) {
            continue;
        }
        
        $works_for = get_post_meta($person->ID, '_entity_works_for', true);
        $member_of = get_post_meta($person->ID, '_entity_member_of', true);
        
        $is_linked = false;
        $main_org = geo_get_main_organization_id();
        
        if ($works_for === 'main_organization' && $main_org == $org_post_id) {
            $is_linked = true;
        } elseif ($works_for == $org_post_id) {
            $is_linked = true;
        } elseif ($member_of === 'main_organization' && $main_org == $org_post_id) {
            $is_linked = true;
        } elseif ($member_of == $org_post_id) {
            $is_linked = true;
        }
        
        if ($is_linked) {
            $person_name = get_the_title($person);
            $person_id = geo_entity_id('Person', sanitize_title($person_name));
            $founders[] = ['@id' => $person_id];
        }
    }
    
    return $founders;
}

/**
 * Récupère tous les employés d'une Organization
 * Recherche les Person dont le rôle est "employee" et qui travaillent pour cette Organization
 */
function geo_get_employees_for_organization($org_post_id) {
    $employees = [];
    
    $person_entities = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => 'Person',
            ],
        ],
    ]);
    
    foreach ($person_entities as $person) {
        $org_role = get_post_meta($person->ID, '_entity_org_role', true);
        
        if ($org_role !== 'employee') {
            continue;
        }
        
        $works_for = get_post_meta($person->ID, '_entity_works_for', true);
        
        $is_linked = false;
        $main_org = geo_get_main_organization_id();
        
        if ($works_for === 'main_organization' && $main_org == $org_post_id) {
            $is_linked = true;
        } elseif ($works_for == $org_post_id) {
            $is_linked = true;
        }
        
        if ($is_linked) {
            $person_name = get_the_title($person);
            $person_id = geo_entity_id('Person', sanitize_title($person_name));
            $employees[] = ['@id' => $person_id];
        }
    }
    
    return $employees;
}
