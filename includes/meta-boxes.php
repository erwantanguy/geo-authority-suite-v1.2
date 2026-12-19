<?php
/**
 * GEO Authority Suite - Meta Boxes
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('add_meta_boxes', function () {

    add_meta_box(
        'entity_details',
        'Details de l\'entite',
        'geo_entity_details_meta_box',
        'entity',
        'normal',
        'high'
    );

    add_meta_box(
        'entity_schema_properties',
        'Proprietes Schema.org',
        'geo_entity_schema_meta_box',
        'entity',
        'normal',
        'high'
    );

    add_meta_box(
        'entity_relations',
        'Relations avec d\'autres entites',
        'geo_entity_relations_meta_box',
        'entity',
        'side',
        'default'
    );

    $ai_indexing_post_types = apply_filters('geo_ai_indexing_post_types', ['post', 'page']);
    foreach ($ai_indexing_post_types as $post_type) {
        add_meta_box(
            'geo_ai_indexing',
            'Indexation IA',
            'geo_ai_indexing_meta_box',
            $post_type,
            'side',
            'default'
        );
    }

});

function geo_entity_details_meta_box($post) {
    wp_nonce_field('geo_entity_meta', 'geo_entity_nonce');

    $canonical = get_post_meta($post->ID, '_entity_canonical', true);
    $synonyms = get_post_meta($post->ID, '_entity_synonyms', true);
    $url = get_post_meta($post->ID, '_entity_url', true);
    ?>

    <table class="form-table">
        <tr>
            <th><label for="entity_canonical">Nom canonique</label></th>
            <td>
                <input type="text"
                       id="entity_canonical"
                       name="entity_canonical"
                       value="<?php echo esc_attr($canonical); ?>"
                       class="regular-text">
                <p class="description">Le nom officiel et unique de cette entite</p>
            </td>
        </tr>

        <tr>
            <th><label for="entity_url">URL officielle</label></th>
            <td>
                <input type="url"
                       id="entity_url"
                       name="entity_url"
                       value="<?php echo esc_url($url); ?>"
                       class="regular-text"
                       placeholder="https://example.com">
                <p class="description">L'URL principale de cette entite (site web, page Wikipedia, etc.)</p>
            </td>
        </tr>

        <tr>
            <th><label for="entity_synonyms">Synonymes / Variantes</label></th>
            <td>
                <textarea id="entity_synonyms"
                          name="entity_synonyms"
                          rows="3"
                          class="large-text"><?php echo esc_textarea($synonyms); ?></textarea>
                <p class="description">Autres noms de l'entite (surnoms, noms de scene, sigles...), separes par des virgules - pas les thematiques (voir knowsAbout pour Person)</p>
            </td>
        </tr>
    </table>

    <?php
}

function geo_entity_schema_meta_box($post) {

    $types = wp_get_post_terms($post->ID, 'entity_type');
    $current_type = $types && !is_wp_error($types) ? $types[0]->name : '';

    $image = get_post_meta($post->ID, '_entity_image', true);
    $same_as = get_post_meta($post->ID, '_entity_same_as', true);

    $job_title = get_post_meta($post->ID, '_entity_job_title', true);
    $knows_about = get_post_meta($post->ID, '_entity_knows_about', true);
    $email = get_post_meta($post->ID, '_entity_email', true);
    $telephone = get_post_meta($post->ID, '_entity_telephone', true);
    $home_location = get_post_meta($post->ID, '_entity_home_location', true);
    $org_role = get_post_meta($post->ID, '_entity_org_role', true);

    $address_street = get_post_meta($post->ID, '_entity_address_street', true);
    $address_city = get_post_meta($post->ID, '_entity_address_city', true);
    $address_postal = get_post_meta($post->ID, '_entity_address_postal', true);
    $address_country = get_post_meta($post->ID, '_entity_address_country', true);

    $contact_point_type = get_post_meta($post->ID, '_entity_contact_point_type', true);
    $contact_point_phone = get_post_meta($post->ID, '_entity_contact_point_phone', true);
    $contact_point_email = get_post_meta($post->ID, '_entity_contact_point_email', true);
    $contact_point_lang = get_post_meta($post->ID, '_entity_contact_point_lang', true);

    ?>

    <div class="geo-schema-properties">

        <h4>Proprietes communes</h4>
        <table class="form-table">
            <tr>
                <th><label for="entity_image">Image / Logo</label></th>
                <td>
                    <input type="url"
                           id="entity_image"
                           name="entity_image"
                           value="<?php echo esc_url($image); ?>"
                           class="regular-text"
                           placeholder="https://example.com/image.jpg">
                    <p class="description">URL de l'image ou logo (ou utilisez l'image a la une)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_same_as">Liens sameAs</label></th>
                <td>
                    <textarea id="entity_same_as"
                              name="entity_same_as"
                              rows="4"
                              class="large-text"
                              placeholder="https://facebook.com/...&#10;https://twitter.com/...&#10;https://linkedin.com/..."><?php echo esc_textarea($same_as); ?></textarea>
                    <p class="description">Liens vers les profils sociaux ou pages externes (un par ligne)</p>
                </td>
            </tr>
        </table>

        <?php if ($current_type === 'Person'): ?>
        <h4>Proprietes Person</h4>
        <table class="form-table">
            <tr>
                <th><label for="entity_job_title">Fonction / Titre</label></th>
                <td>
                    <input type="text"
                           id="entity_job_title"
                           name="entity_job_title"
                           value="<?php echo esc_attr($job_title); ?>"
                           class="regular-text"
                           placeholder="CEO, Developpeur, etc.">
                    <p class="description">Separé par des virgules si plusieurs : "Ecrivaine publique, Correctrice"</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_knows_about">Domaines d'expertise (knowsAbout)</label></th>
                <td>
                    <textarea id="entity_knows_about"
                              name="entity_knows_about"
                              rows="3"
                              class="large-text"
                              placeholder="Mise en scene, Theatre, Decentralisation theatrale"><?php echo esc_textarea($knows_about); ?></textarea>
                    <p class="description">Thematisques maitrisees par la personne, separees par des virgules. Ne pas mettre les variantes du nom ici (utiliser Synonymes / Variantes)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_email">Email</label></th>
                <td>
                    <input type="email"
                           id="entity_email"
                           name="entity_email"
                           value="<?php echo esc_attr($email); ?>"
                           class="regular-text">
                </td>
            </tr>

            <tr>
                <th><label for="entity_telephone">Telephone</label></th>
                <td>
                    <input type="tel"
                           id="entity_telephone"
                           name="entity_telephone"
                           value="<?php echo esc_attr($telephone); ?>"
                           class="regular-text"
                           placeholder="+33612345678">
                </td>
            </tr>

            <tr>
                <th><label for="entity_home_location">Localisation (SEO local)</label></th>
                <td>
                    <input type="text"
                           id="entity_home_location"
                           name="entity_home_location"
                           value="<?php echo esc_attr($home_location); ?>"
                           class="regular-text"
                           placeholder="Saumur">
                    <p class="description">Ville de residence / base (homeLocation). Renforce l'ancrage local.</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_org_role">Role dans l'organisation</label></th>
                <td>
                    <select id="entity_org_role" name="entity_org_role" class="regular-text">
                        <option value="" <?php selected($org_role, ''); ?>>-- Non defini --</option>
                        <option value="founder" <?php selected($org_role, 'founder'); ?>>Fondateur (actif)</option>
                        <option value="founder_former" <?php selected($org_role, 'founder_former'); ?>>Fondateur (parti)</option>
                        <option value="employee" <?php selected($org_role, 'employee'); ?>>Employe</option>
                        <option value="member" <?php selected($org_role, 'member'); ?>>Membre</option>
                    </select>
                    <p class="description">Definit la relation avec l'organisation (genere "founder" dans Organization)</p>
                </td>
            </tr>
        </table>
        <?php endif; ?>

        <?php if (in_array($current_type, ['Organization', 'LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'])): ?>
        <h4>Adresse postale</h4>
        <table class="form-table">
            <tr>
                <th><label for="entity_address_street">Rue</label></th>
                <td>
                    <input type="text"
                           id="entity_address_street"
                           name="entity_address_street"
                           value="<?php echo esc_attr($address_street); ?>"
                           class="regular-text">
                </td>
            </tr>

            <tr>
                <th><label for="entity_address_city">Ville</label></th>
                <td>
                    <input type="text"
                           id="entity_address_city"
                           name="entity_address_city"
                           value="<?php echo esc_attr($address_city); ?>"
                           class="regular-text">
                </td>
            </tr>

            <tr>
                <th><label for="entity_address_postal">Code postal</label></th>
                <td>
                    <input type="text"
                           id="entity_address_postal"
                           name="entity_address_postal"
                           value="<?php echo esc_attr($address_postal); ?>"
                           class="regular-text">
                </td>
            </tr>

            <tr>
                <th><label for="entity_address_country">Pays</label></th>
                <td>
                    <input type="text"
                           id="entity_address_country"
                           name="entity_address_country"
                           value="<?php echo esc_attr($address_country); ?>"
                           class="regular-text"
                           placeholder="FR">
                    <p class="description">Code pays ISO (FR, US, GB, etc.)</p>
                </td>
            </tr>
        </table>
        <?php endif; ?>

        <?php if (in_array($current_type, ['LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'], true)):
            $latitude = get_post_meta($post->ID, '_entity_latitude', true);
            $longitude = get_post_meta($post->ID, '_entity_longitude', true);
            $opening_hours = get_post_meta($post->ID, '_entity_opening_hours', true);
            $opening_hours = is_array($opening_hours) ? $opening_hours : [];
            $opening_days = [
                'Monday' => 'Lundi', 'Tuesday' => 'Mardi', 'Wednesday' => 'Mercredi',
                'Thursday' => 'Jeudi', 'Friday' => 'Vendredi', 'Saturday' => 'Samedi', 'Sunday' => 'Dimanche',
            ];
        ?>
        <h4>Coordonnees GPS</h4>
        <p class="description">Coordonnees decimales du lieu. Les deux valeurs sont necessaires.</p>
        <table class="form-table">
            <tr>
                <th><label for="entity_latitude">Latitude</label></th>
                <td><input type="number" id="entity_latitude" name="entity_latitude" value="<?php echo esc_attr($latitude); ?>" min="-90" max="90" step="any"></td>
            </tr>
            <tr>
                <th><label for="entity_longitude">Longitude</label></th>
                <td><input type="number" id="entity_longitude" name="entity_longitude" value="<?php echo esc_attr($longitude); ?>" min="-180" max="180" step="any"></td>
            </tr>
        </table>

        <h4>Horaires d'ouverture habituels</h4>
        <p class="description">Deux plages possibles par jour. Laissez vides les jours fermes ou inconnus. Les horaires exceptionnels ne sont pas geres ici.</p>
        <table class="form-table">
            <?php foreach ($opening_days as $day => $label): ?>
            <tr>
                <th scope="row"><?php echo esc_html($label); ?></th>
                <td>
                    <?php for ($slot = 0; $slot < 2; $slot++): ?>
                    <label><?php echo esc_html($label . ' - ouverture ' . ($slot + 1)); ?>
                        <input type="time" name="entity_opening_hours[<?php echo esc_attr($day); ?>][<?php echo $slot; ?>][opens]" value="<?php echo esc_attr($opening_hours[$day][$slot]['opens'] ?? ''); ?>">
                    </label>
                    <label><?php echo esc_html($label . ' - fermeture ' . ($slot + 1)); ?>
                        <input type="time" name="entity_opening_hours[<?php echo esc_attr($day); ?>][<?php echo $slot; ?>][closes]" value="<?php echo esc_attr($opening_hours[$day][$slot]['closes'] ?? ''); ?>">
                    </label><br>
                    <?php endfor; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>

        <?php if (in_array($current_type, ['Organization', 'LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'])): ?>
        <h4>Contact principal</h4>
        <table class="form-table">
            <tr>
                <th><label for="entity_email">Email</label></th>
                <td>
                    <input type="email"
                           id="entity_email"
                           name="entity_email"
                           value="<?php echo esc_attr($email); ?>"
                           class="regular-text">
                </td>
            </tr>

            <tr>
                <th><label for="entity_telephone">Telephone</label></th>
                <td>
                    <input type="tel"
                           id="entity_telephone"
                           name="entity_telephone"
                           value="<?php echo esc_attr($telephone); ?>"
                           class="regular-text"
                           placeholder="+33241525472">
                </td>
            </tr>
        </table>

        <h4>Point de contact structure (contactPoint)</h4>
        <p class="description" style="margin-bottom: 10px;">Optionnel. Permet de mieux structurer le contact pour Google (type de service, langue).</p>
        <table class="form-table">
            <tr>
                <th><label for="entity_contact_point_type">Type de contact</label></th>
                <td>
                    <select id="entity_contact_point_type" name="entity_contact_point_type">
                        <option value="">-- Non utilise --</option>
                        <option value="customer service" <?php selected($contact_point_type, 'customer service'); ?>>Service client</option>
                        <option value="technical support" <?php selected($contact_point_type, 'technical support'); ?>>Support technique</option>
                        <option value="billing support" <?php selected($contact_point_type, 'billing support'); ?>>Facturation</option>
                        <option value="sales" <?php selected($contact_point_type, 'sales'); ?>>Commercial</option>
                        <option value="reservations" <?php selected($contact_point_type, 'reservations'); ?>>Reservations</option>
                    </select>
                </td>
            </tr>

            <tr>
                <th><label for="entity_contact_point_phone">Telephone contactPoint</label></th>
                <td>
                    <input type="tel"
                           id="entity_contact_point_phone"
                           name="entity_contact_point_phone"
                           value="<?php echo esc_attr($contact_point_phone); ?>"
                           class="regular-text"
                           placeholder="+33241525472">
                    <p class="description">Laissez vide pour utiliser le telephone principal</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_contact_point_email">Email contactPoint</label></th>
                <td>
                    <input type="email"
                           id="entity_contact_point_email"
                           name="entity_contact_point_email"
                           value="<?php echo esc_attr($contact_point_email); ?>"
                           class="regular-text">
                    <p class="description">Laissez vide pour utiliser l'email principal</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_contact_point_lang">Langue disponible</label></th>
                <td>
                    <input type="text"
                           id="entity_contact_point_lang"
                           name="entity_contact_point_lang"
                           value="<?php echo esc_attr($contact_point_lang ?: 'French'); ?>"
                           class="regular-text"
                           placeholder="French">
                    <p class="description">Langue du service (French, English, etc.)</p>
                </td>
            </tr>
        </table>
        <?php endif; ?>

        <?php
        $area_served_types = ['Organization', 'LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store', 'Service'];
        if (in_array($current_type, $area_served_types)):
            $area_served_scope = get_post_meta($post->ID, '_entity_area_served_scope', true);
            $area_served_name = get_post_meta($post->ID, '_entity_area_served_name', true);
            $area_served_cities = get_post_meta($post->ID, '_entity_area_served_cities', true);
        ?>
        <h4>Zone desservie (areaServed)</h4>
        <p class="description" style="margin-bottom: 10px;">Optionnel. Definit la zone geographique couverte par vos services.</p>
        <table class="form-table">
            <tr>
                <th><label for="entity_area_served_scope">Portee</label></th>
                <td>
                    <select id="entity_area_served_scope" name="entity_area_served_scope">
                        <option value="">-- Non definie --</option>
                        <option value="City" <?php selected($area_served_scope, 'City'); ?>>Locale (ville)</option>
                        <option value="AdministrativeArea" <?php selected($area_served_scope, 'AdministrativeArea'); ?>>Regionale (region/departement)</option>
                        <option value="Country" <?php selected($area_served_scope, 'Country'); ?>>Nationale (pays)</option>
                        <option value="GeoShape" <?php selected($area_served_scope, 'GeoShape'); ?>>Internationale / Monde</option>
                    </select>
                </td>
            </tr>

            <tr>
                <th><label for="entity_area_served_name">Zone</label></th>
                <td>
                    <input type="text"
                           id="entity_area_served_name"
                           name="entity_area_served_name"
                           value="<?php echo esc_attr($area_served_name); ?>"
                           class="regular-text"
                           placeholder="France, Pays de la Loire, Saumur...">
                    <p class="description">Nom de la zone (ex: France, Bretagne, Paris, etc.)</p>
                </td>
            </tr>
            <?php if (in_array($current_type, ['LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'], true)): ?>
            <tr>
                <th><label for="entity_area_served_cities">Autres villes desservies</label></th>
                <td>
                    <textarea id="entity_area_served_cities" name="entity_area_served_cities" rows="4" class="large-text"><?php echo esc_textarea($area_served_cities); ?></textarea>
                    <p class="description">Une ville par ligne, uniquement si elle fait partie de la zone effectivement desservie. Ne pas confondre avec la provenance des visiteurs.</p>
                </td>
            </tr>
            <?php endif; ?>
        </table>
        <?php endif; ?>

        <?php
        if (geo_is_creative_work_type($current_type)):
            $cw_about          = get_post_meta($post->ID, '_entity_cw_about', true);
            $cw_headline       = get_post_meta($post->ID, '_entity_cw_headline', true);
            $cw_date_published = get_post_meta($post->ID, '_entity_cw_date_published', true);
            $cw_date_modified  = get_post_meta($post->ID, '_entity_cw_date_modified', true);
            $cw_language       = get_post_meta($post->ID, '_entity_cw_language', true);
            $cw_license        = get_post_meta($post->ID, '_entity_cw_license', true);
            $cw_keywords       = get_post_meta($post->ID, '_entity_cw_keywords', true);
            $cw_free           = get_post_meta($post->ID, '_entity_cw_free', true);
            $cw_encoding       = get_post_meta($post->ID, '_entity_cw_encoding', true);
            $cw_thumbnail      = get_post_meta($post->ID, '_entity_cw_thumbnail', true);
            $cw_genre          = get_post_meta($post->ID, '_entity_cw_genre', true);
            $cw_alt_headline   = get_post_meta($post->ID, '_entity_cw_alternative_headline', true);
            $cw_time_required  = get_post_meta($post->ID, '_entity_cw_time_required', true);
            $cw_music_by       = get_post_meta($post->ID, '_entity_cw_music_by', true);
            $cw_actors         = get_post_meta($post->ID, '_entity_cw_actors', true);
            $cw_contributors   = get_post_meta($post->ID, '_entity_cw_contributors', true);
            $cw_sponsors       = get_post_meta($post->ID, '_entity_cw_sponsors', true);
        ?>
        <h4>Proprietes CreativeWork</h4>
        <p class="description" style="margin-bottom: 10px;">
            Conforme a la documentation officielle
            <a href="https://schema.org/CreativeWork" target="_blank" rel="noopener noreferrer">schema.org/CreativeWork</a>.
        </p>
        <table class="form-table">
            <?php if ($current_type === 'Article'): ?>
            <tr>
                <th><label for="entity_cw_headline">Titre (headline)</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_headline"
                           name="entity_cw_headline"
                           value="<?php echo esc_attr($cw_headline); ?>"
                           class="regular-text"
                           placeholder="Titre de l'article (110 caracteres max recommande)">
                    <p class="description">Specifique au type Article</p>
                </td>
            </tr>
            <?php endif; ?>

            <tr>
                <th><label for="entity_cw_about">Sujet (about)</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_about"
                           name="entity_cw_about"
                           value="<?php echo esc_attr($cw_about); ?>"
                           class="regular-text"
                           placeholder="Ex : Karting indoor, SEO local...">
                    <p class="description">Le sujet principal de l'oeuvre (genere un Thing nomme)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_date_published">Date de publication</label></th>
                <td>
                    <input type="date"
                           id="entity_cw_date_published"
                           name="entity_cw_date_published"
                           value="<?php echo esc_attr($cw_date_published); ?>">
                    <p class="description">datePublished</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_date_modified">Date de mise a jour</label></th>
                <td>
                    <input type="date"
                           id="entity_cw_date_modified"
                           name="entity_cw_date_modified"
                           value="<?php echo esc_attr($cw_date_modified); ?>">
                    <p class="description">dateModified - renforce la fraicheur (EEAT)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_language">Langue</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_language"
                           name="entity_cw_language"
                           value="<?php echo esc_attr($cw_language ?: 'fr-FR'); ?>"
                           class="regular-text"
                           placeholder="fr-FR">
                    <p class="description">inLanguage (code BCP 47)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_license">Licence</label></th>
                <td>
                    <input type="url"
                           id="entity_cw_license"
                           name="entity_cw_license"
                           value="<?php echo esc_url($cw_license); ?>"
                           class="regular-text"
                           placeholder="https://creativecommons.org/licenses/by-sa/4.0/">
                    <p class="description">URL de la licence du contenu</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_keywords">Mots-cles</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_keywords"
                           name="entity_cw_keywords"
                           value="<?php echo esc_attr($cw_keywords); ?>"
                           class="regular-text"
                           placeholder="karting, rennes, bretagne">
                    <p class="description">Separes par des virgules</p>
                </td>
            </tr>

            <tr>
                <th>Acces gratuit</th>
                <td>
                    <label>
                        <input type="checkbox"
                               name="entity_cw_free"
                               value="1"
                               <?php checked($cw_free, '1'); ?>>
                        Contenu accessible gratuitement (isAccessibleForFree)
                    </label>
                    <p class="description">Important pour les IA : indique que le contenu peut etre cite librement</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_encoding">Media associe (encoding)</label></th>
                <td>
                    <input type="url"
                           id="entity_cw_encoding"
                           name="entity_cw_encoding"
                           value="<?php echo esc_url($cw_encoding); ?>"
                           class="regular-text"
                           placeholder="https://example.com/video.mp4">
                    <p class="description">URL du media associe (video, audio, PDF...)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_thumbnail">Miniature (thumbnailUrl)</label></th>
                <td>
                    <input type="url"
                           id="entity_cw_thumbnail"
                           name="entity_cw_thumbnail"
                           value="<?php echo esc_url($cw_thumbnail); ?>"
                           class="regular-text"
                           placeholder="https://example.com/miniature.jpg">
                    <p class="description">Utile pour VideoObject et Article</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_genre">Genre</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_genre"
                           name="entity_cw_genre"
                           value="<?php echo esc_attr($cw_genre); ?>"
                           class="regular-text"
                           placeholder="Theatre, Musique, Cinema, Documentaire...">
                    <p class="description">Genre de l'oeuvre</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_alternative_headline">Sous-titre (alternativeHeadline)</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_alternative_headline"
                           name="entity_cw_alternative_headline"
                           value="<?php echo esc_attr($cw_alt_headline); ?>"
                           class="regular-text"
                           placeholder="Citation, accroche secondaire...">
                    <p class="description">Sous-titre ou accroche alternative de l'oeuvre</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_time_required">Duree (timeRequired)</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_time_required"
                           name="entity_cw_time_required"
                           value="<?php echo esc_attr($cw_time_required); ?>"
                           class="regular-text"
                           placeholder="PT1H30M">
                    <p class="description">Duree au format ISO 8601 (PT1H30M = 1h30, PT45M = 45 min)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_music_by">Musique (musicBy)</label></th>
                <td>
                    <input type="text"
                           id="entity_cw_music_by"
                           name="entity_cw_music_by"
                           value="<?php echo esc_attr($cw_music_by); ?>"
                           class="regular-text"
                           placeholder="Nom du compositeur ou musicien">
                    <p class="description">Nom libre : genere {"@type":"Person","name":"..."} sans creer d'entite</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_actors">Distribution (actor)</label></th>
                <td>
                    <textarea id="entity_cw_actors"
                              name="entity_cw_actors"
                              rows="4"
                              class="large-text"
                              placeholder="Un nom par ligne :&#10;Louna Astier&#10;Nina Bouffier"><?php echo esc_textarea($cw_actors); ?></textarea>
                    <p class="description">Un nom par ligne - personnes de passage, sans creer d'entite</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_contributors">Contributeurs (contributor)</label></th>
                <td>
                    <textarea id="entity_cw_contributors"
                              name="entity_cw_contributors"
                              rows="4"
                              class="large-text"
                              placeholder="Nom | Role - un par ligne :&#10;Maeva Roure | Lumiere&#10;Catherine Sardi | Costumes"><?php echo esc_textarea($cw_contributors); ?></textarea>
                    <p class="description">Format : Nom | Role (un par ligne)</p>
                </td>
            </tr>

            <tr>
                <th><label for="entity_cw_sponsors">Soutiens / partenaires (sponsor)</label></th>
                <td>
                    <textarea id="entity_cw_sponsors"
                              name="entity_cw_sponsors"
                              rows="4"
                              class="large-text"
                              placeholder="Nom | Region - un par ligne :&#10;Theatre Joliette | Bouches-du-Rhone (13)"><?php echo esc_textarea($cw_sponsors); ?></textarea>
                    <p class="description">Format : Nom | Region (optionnelle, un par ligne)</p>
                </td>
            </tr>
        </table>
        <?php endif; ?>

    </div>

    <?php
}

function geo_entity_relations_meta_box($post) {

    $works_for = get_post_meta($post->ID, '_entity_works_for', true);
    $member_of = get_post_meta($post->ID, '_entity_member_of', true);
    $provider = get_post_meta($post->ID, '_entity_provider', true);
    $cw_author = get_post_meta($post->ID, '_entity_cw_author', true);
    $cw_author_name = get_post_meta($post->ID, '_entity_cw_author_name', true);
    $cw_creator = get_post_meta($post->ID, '_entity_cw_creator', true);
    $cw_publisher = get_post_meta($post->ID, '_entity_cw_publisher', true);
    $cw_director = get_post_meta($post->ID, '_entity_cw_director', true);
    $cw_director_name = get_post_meta($post->ID, '_entity_cw_director_name', true);
    $cw_production_company = get_post_meta($post->ID, '_entity_cw_production_company', true);

    $types = wp_get_post_terms($post->ID, 'entity_type');
    $current_type = $types && !is_wp_error($types) ? $types[0]->name : '';

    $organizations = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => ['Organization', 'LocalBusiness'],
            ],
        ],
    ]);

    $persons = get_posts([
        'post_type'      => 'entity',
        'posts_per_page' => -1,
        'tax_query'      => [
            [
                'taxonomy' => 'entity_type',
                'field'    => 'name',
                'terms'    => ['Person'],
            ],
        ],
    ]);

    $site_name = get_bloginfo('name');

    ?>

    <?php if ($current_type === 'Service'): ?>
    <p>
        <label for="entity_provider"><strong>Fournisseur (provider)</strong></label><br>
        <select id="entity_provider" name="entity_provider" style="width: 100%;">
            <option value="">-- Aucun --</option>
            <option value="main_organization" <?php selected($provider, 'main_organization'); ?>>
                <?php echo esc_html($site_name); ?> (Organization principale)
            </option>
            <?php foreach ($organizations as $org): ?>
                <option value="<?php echo $org->ID; ?>" <?php selected($provider, $org->ID); ?>>
                    <?php echo esc_html($org->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">L'organisation qui fournit ce service (ferme le graphe semantique)</span>
    </p>
    <?php endif; ?>

    <?php if (geo_is_creative_work_type($current_type)): ?>
    <p>
        <label for="entity_cw_author"><strong>Auteur (author)</strong></label><br>
        <select id="entity_cw_author" name="entity_cw_author" style="width: 100%;">
            <option value="">-- Aucun --</option>
            <?php foreach ($persons as $person): ?>
                <option value="<?php echo $person->ID; ?>" <?php selected($cw_author, $person->ID); ?>>
                    <?php echo esc_html($person->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">L'entite Person auteure de l'oeuvre (renforce l'EEAT)</span>
    </p>

    <p>
        <label for="entity_cw_author_name"><strong>Ou nom de l'auteur (texte libre)</strong></label><br>
        <input type="text"
               id="entity_cw_author_name"
               name="entity_cw_author_name"
               value="<?php echo esc_attr($cw_author_name); ?>"
               style="width: 100%;"
               placeholder="Ex : Marie-Claude Verdier">
        <span class="description">Utilise si aucune entite selectionnee ci-dessus - personnes de passage, sans creer d'entite</span>
    </p>

    <p>
        <label for="entity_cw_creator"><strong>Createur (creator)</strong></label><br>
        <select id="entity_cw_creator" name="entity_cw_creator" style="width: 100%;">
            <option value="">-- Aucun --</option>
            <?php foreach (array_merge($persons, $organizations) as $creator_entity): ?>
                <option value="<?php echo $creator_entity->ID; ?>" <?php selected($cw_creator, $creator_entity->ID); ?>>
                    <?php echo esc_html($creator_entity->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">Createur alternatif (Person ou Organization)</span>
    </p>

    <p>
        <label for="entity_cw_publisher"><strong>Editeur (publisher)</strong></label><br>
        <select id="entity_cw_publisher" name="entity_cw_publisher" style="width: 100%;">
            <option value="">-- Aucun --</option>
            <option value="main_organization" <?php selected($cw_publisher, 'main_organization'); ?>>
                <?php echo esc_html($site_name); ?> (Organization principale)
            </option>
            <?php foreach ($organizations as $org): ?>
                <option value="<?php echo $org->ID; ?>" <?php selected($cw_publisher, $org->ID); ?>>
                    <?php echo esc_html($org->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">L'organisation qui edite l'oeuvre</span>
    </p>

    <p>
        <label for="entity_cw_director"><strong>Metteur en scene / Realisateur (director)</strong></label><br>
        <select id="entity_cw_director" name="entity_cw_director" style="width: 100%;">
            <option value="">-- Aucun --</option>
            <?php foreach ($persons as $person): ?>
                <option value="<?php echo $person->ID; ?>" <?php selected($cw_director, $person->ID); ?>>
                    <?php echo esc_html($person->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">Entite Person : genere une reference @id</span>
    </p>

    <p>
        <label for="entity_cw_director_name"><strong>Ou nom du director (texte libre)</strong></label><br>
        <input type="text"
               id="entity_cw_director_name"
               name="entity_cw_director_name"
               value="<?php echo esc_attr($cw_director_name); ?>"
               style="width: 100%;"
               placeholder="Ex : Julien Bouffier">
        <span class="description">Utilise si aucune entite selectionnee ci-dessus</span>
    </p>

    <p>
        <label for="entity_cw_production_company"><strong>Societe de production (productionCompany)</strong></label><br>
        <select id="entity_cw_production_company" name="entity_cw_production_company" style="width: 100%;">
            <option value="">-- Aucune --</option>
            <option value="main_organization" <?php selected($cw_production_company, 'main_organization'); ?>>
                <?php echo esc_html($site_name); ?> (Organization principale)
            </option>
            <?php foreach ($organizations as $org): ?>
                <option value="<?php echo $org->ID; ?>" <?php selected($cw_production_company, $org->ID); ?>>
                    <?php echo esc_html($org->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">La structure qui produit l'oeuvre (reference @id)</span>
    </p>
    <?php endif; ?>

    <?php if ($current_type === 'Person' || $current_type === ''): ?>
    <p>
        <label for="entity_works_for"><strong>Travaille pour (worksFor)</strong></label><br>
        <select id="entity_works_for" name="entity_works_for" style="width: 100%;">
            <option value="">-- Aucune --</option>
            <option value="main_organization" <?php selected($works_for, 'main_organization'); ?>>
                <?php echo esc_html($site_name); ?> (Organization principale)
            </option>
            <?php foreach ($organizations as $org): ?>
                <option value="<?php echo $org->ID; ?>" <?php selected($works_for, $org->ID); ?>>
                    <?php echo esc_html($org->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">Pour les Person : l'organisation employeur</span>
    </p>

    <p>
        <label for="entity_member_of"><strong>Membre de (memberOf)</strong></label><br>
        <select id="entity_member_of" name="entity_member_of" style="width: 100%;">
            <option value="">-- Aucune --</option>
            <option value="main_organization" <?php selected($member_of, 'main_organization'); ?>>
                <?php echo esc_html($site_name); ?> (Organization principale)
            </option>
            <?php foreach ($organizations as $org): ?>
                <option value="<?php echo $org->ID; ?>" <?php selected($member_of, $org->ID); ?>>
                    <?php echo esc_html($org->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="description">Pour les Person : organisation dont la personne est membre</span>
    </p>
    <?php endif; ?>

    <?php
}

add_action('save_post_entity', function ($post_id) {

    if (!isset($_POST['geo_entity_nonce']) || !wp_verify_nonce($_POST['geo_entity_nonce'], 'geo_entity_meta')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = [
        'entity_canonical'          => 'sanitize_text_field',
        'entity_url'                => 'esc_url_raw',
        'entity_synonyms'           => 'sanitize_textarea_field',
        'entity_image'              => 'esc_url_raw',
        'entity_same_as'            => 'sanitize_textarea_field',
        'entity_job_title'          => 'sanitize_text_field',
        'entity_knows_about'        => 'sanitize_textarea_field',
        'entity_email'              => 'sanitize_email',
        'entity_telephone'          => 'sanitize_text_field',
        'entity_home_location'      => 'sanitize_text_field',
        'entity_org_role'           => 'sanitize_text_field',
        'entity_address_street'     => 'sanitize_text_field',
        'entity_address_city'       => 'sanitize_text_field',
        'entity_address_postal'     => 'sanitize_text_field',
        'entity_address_country'    => 'sanitize_text_field',
        'entity_latitude'           => 'sanitize_text_field',
        'entity_longitude'          => 'sanitize_text_field',
        'entity_area_served_cities' => 'sanitize_textarea_field',
        'entity_contact_point_type' => 'sanitize_text_field',
        'entity_contact_point_phone'=> 'sanitize_text_field',
        'entity_contact_point_email'=> 'sanitize_email',
        'entity_contact_point_lang' => 'sanitize_text_field',
        'entity_area_served_scope'  => 'sanitize_text_field',
        'entity_area_served_name'   => 'sanitize_text_field',
        'entity_works_for'          => 'sanitize_text_field',
        'entity_member_of'          => 'sanitize_text_field',
        'entity_provider'           => 'sanitize_text_field',
        'entity_cw_author'          => 'sanitize_text_field',
        'entity_cw_author_name'     => 'sanitize_text_field',
        'entity_cw_creator'         => 'sanitize_text_field',
        'entity_cw_publisher'       => 'sanitize_text_field',
        'entity_cw_director'        => 'sanitize_text_field',
        'entity_cw_director_name'   => 'sanitize_text_field',
        'entity_cw_production_company' => 'sanitize_text_field',
        'entity_cw_about'           => 'sanitize_text_field',
        'entity_cw_headline'        => 'sanitize_text_field',
        'entity_cw_date_published'  => 'sanitize_text_field',
        'entity_cw_date_modified'   => 'sanitize_text_field',
        'entity_cw_language'        => 'sanitize_text_field',
        'entity_cw_license'         => 'esc_url_raw',
        'entity_cw_keywords'        => 'sanitize_text_field',
        'entity_cw_encoding'        => 'esc_url_raw',
        'entity_cw_thumbnail'       => 'esc_url_raw',
        'entity_cw_genre'           => 'sanitize_text_field',
        'entity_cw_alternative_headline' => 'sanitize_text_field',
        'entity_cw_time_required'   => 'sanitize_text_field',
        'entity_cw_music_by'        => 'sanitize_text_field',
        'entity_cw_actors'          => 'sanitize_textarea_field',
        'entity_cw_contributors'    => 'sanitize_textarea_field',
        'entity_cw_sponsors'        => 'sanitize_textarea_field',
    ];

    foreach ($fields as $field => $sanitize_function) {
        if (isset($_POST[$field])) {
            $value = call_user_func($sanitize_function, $_POST[$field]);
            update_post_meta($post_id, '_' . $field, $value);
        }
    }

    if (isset($_POST['entity_opening_hours']) && is_array($_POST['entity_opening_hours'])) {
        $hours = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day) {
            for ($slot = 0; $slot < 2; $slot++) {
                $opens = $_POST['entity_opening_hours'][$day][$slot]['opens'] ?? '';
                $closes = $_POST['entity_opening_hours'][$day][$slot]['closes'] ?? '';
                if (is_string($opens) && is_string($closes)
                    && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $opens)
                    && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $closes)) {
                    $hours[$day][$slot] = ['opens' => $opens, 'closes' => $closes];
                }
            }
        }
        update_post_meta($post_id, '_entity_opening_hours', $hours);
    }

    // Checkbox isAccessibleForFree (absent du POST si decochee)
    if (isset($_POST['entity_cw_free']) && $_POST['entity_cw_free'] === '1') {
        update_post_meta($post_id, '_entity_cw_free', '1');
    } else {
        delete_post_meta($post_id, '_entity_cw_free');
    }

});

function geo_ai_indexing_meta_box($post) {
    wp_nonce_field('geo_ai_indexing_meta', 'geo_ai_indexing_nonce');

    $exclude_ai = get_post_meta($post->ID, GEO_AI_Indexing::META_EXCLUDE_AI, true);
    $exclude_llm = get_post_meta($post->ID, GEO_AI_Indexing::META_EXCLUDE_LLM, true);
    $declaration = get_post_meta($post->ID, GEO_AI_Indexing::META_CONTENT_DECLARATION, true);

    $declaration_labels = GEO_AI_Indexing::get_declaration_labels();
    $default_declaration = get_option('geo_default_content_declaration', 'original');

    ?>
    <div class="geo-ai-indexing-metabox">
        <p>
            <label>
                <input type="checkbox" 
                       name="geo_exclude_ai" 
                       value="1"
                       <?php checked($exclude_ai, '1'); ?>>
                <strong>Exclure de l'indexation IA</strong>
            </label>
            <br>
            <span class="description">Ajoute <code>data-noai</code> et la meta <code>noai</code></span>
        </p>

        <p>
            <label>
                <input type="checkbox" 
                       name="geo_exclude_llm" 
                       value="1"
                       <?php checked($exclude_llm, '1'); ?>>
                <strong>Exclure des LLM</strong>
            </label>
            <br>
            <span class="description">Ajoute <code>data-nollm</code> spécifiquement</span>
        </p>

        <hr>

        <p>
            <label for="geo_content_declaration"><strong>Déclaration de contenu</strong></label>
            <select name="geo_content_declaration" id="geo_content_declaration" style="width: 100%; margin-top: 5px;">
                <option value="default" <?php selected($declaration, ''); selected($declaration, 'default'); ?>>
                    Par défaut (<?php echo esc_html($declaration_labels[$default_declaration] ?? 'Original'); ?>)
                </option>
                <?php foreach ($declaration_labels as $value => $label): ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($declaration, $value); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p class="description" style="margin-top: 10px;">
            La déclaration indique aux IA l'origine de ce contenu 
            via <code>&lt;meta name="ai-content-declaration"&gt;</code>.
        </p>
    </div>
    <?php
}

add_action('save_post', function($post_id, $post) {
    if (!isset($_POST['geo_ai_indexing_nonce']) || 
        !wp_verify_nonce($_POST['geo_ai_indexing_nonce'], 'geo_ai_indexing_meta')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $allowed_post_types = apply_filters('geo_ai_indexing_post_types', ['post', 'page']);
    if (!in_array($post->post_type, $allowed_post_types)) {
        return;
    }

    if (isset($_POST['geo_exclude_ai'])) {
        update_post_meta($post_id, GEO_AI_Indexing::META_EXCLUDE_AI, '1');
    } else {
        delete_post_meta($post_id, GEO_AI_Indexing::META_EXCLUDE_AI);
    }

    if (isset($_POST['geo_exclude_llm'])) {
        update_post_meta($post_id, GEO_AI_Indexing::META_EXCLUDE_LLM, '1');
    } else {
        delete_post_meta($post_id, GEO_AI_Indexing::META_EXCLUDE_LLM);
    }

    $declaration = sanitize_text_field($_POST['geo_content_declaration'] ?? 'default');

    if ($declaration === 'default') {
        delete_post_meta($post_id, GEO_AI_Indexing::META_CONTENT_DECLARATION);
    } else {
        $valid_declarations = array_keys(GEO_AI_Indexing::get_declaration_labels());
        if (in_array($declaration, $valid_declarations)) {
            update_post_meta($post_id, GEO_AI_Indexing::META_CONTENT_DECLARATION, $declaration);
        }
    }

}, 10, 2);
