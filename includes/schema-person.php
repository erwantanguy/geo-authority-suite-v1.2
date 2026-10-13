<?php
/**
 * GEO Authority Suite - Schema Person (auteurs WordPress)
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', function () {

    if (!is_singular()) {
        return;
    }

    $author_id = get_post_field('post_author', get_queried_object_id());
    if (!$author_id) {
        return;
    }

    // Exclusion manuelle : profil utilisateur marque a exclure (ex : compte admin)
    if (get_user_meta($author_id, 'geo_exclude_author_schema', true) === '1') {
        return;
    }

    $author_name = get_the_author_meta('display_name', $author_id);
    $author_description = get_the_author_meta('description', $author_id);
    $author_url = get_author_posts_url($author_id);

    // Déduplication : une entite Person du meme nom existe deja dans le graphe
    if (!empty($author_name) && geo_person_entity_exists($author_name)) {
        return;
    }

    $person = [
        '@type' => 'Person',
        '@id'   => geo_entity_id('person', sanitize_title($author_name)),
        'name'  => $author_name,
        'url'   => $author_url,
    ];

    if (!empty($author_description)) {
        $person['description'] = $author_description;
    }

    $avatar_url = get_avatar_url($author_id, ['size' => 200]);
    if ($avatar_url) {
        $person['image'] = $avatar_url;
    }

    // worksFor : vers l'entite Organization reelle du graphe si elle existe
    // (evite une reference @id pendante vers #organization)
    $org_id = geo_get_organization_entity_id();
    $person['worksFor'] = [
        '@id' => !empty($org_id) ? $org_id : geo_entity_id('organization'),
    ];

    $social_links = [];
    $author_twitter = get_the_author_meta('twitter', $author_id);
    $author_linkedin = get_the_author_meta('linkedin', $author_id);
    $author_facebook = get_the_author_meta('facebook', $author_id);

    if ($author_twitter) $social_links[] = $author_twitter;
    if ($author_linkedin) $social_links[] = $author_linkedin;
    if ($author_facebook) $social_links[] = $author_facebook;

    if (!empty($social_links)) {
        $person['sameAs'] = $social_links;
    }

    /**
     * Filtre le schema Person genere pour l'auteur de la page courante.
     *
     * Retourner false (ou un tableau vide) pour exclure l'auteur du graphe,
     * ou un tableau modifie pour l'enrichir.
     *
     * @param array|false $person    Schema Person genere.
     * @param int         $author_id ID de l'utilisateur auteur.
     */
    $person = apply_filters('geo_author_person_schema', $person, $author_id);
    if (empty($person)) {
        return;
    }

    geo_register_entity($person);

}, 21);

/**
 * Verifie si une entite Person du meme nom est deja enregistree dans le graphe.
 *
 * @param string $name Nom affiche de l'auteur.
 * @return bool
 */
function geo_person_entity_exists(string $name): bool {
    if ($name === '') {
        return false;
    }

    foreach (geo_get_entities_by_type('Person') as $entity) {
        if (isset($entity['name']) && strcasecmp(trim($entity['name']), trim($name)) === 0) {
            return true;
        }
    }

    return false;
}

/**
 * Retourne le @id de la premiere entite Organization du graphe (sinon vide).
 *
 * @return string
 */
function geo_get_organization_entity_id(): string {
    foreach (['Organization', 'LocalBusiness', 'ProfessionalService', 'Restaurant', 'Store'] as $type) {
        foreach (geo_get_entities_by_type($type) as $entity) {
            if (!empty($entity['@id'])) {
                return $entity['@id'];
            }
        }
    }

    return '';
}

add_action('show_user_profile', 'geo_add_social_fields_to_profile');
add_action('edit_user_profile', 'geo_add_social_fields_to_profile');

function geo_add_social_fields_to_profile($user) {
    ?>
    <h2>Reseaux Sociaux (pour Schema.org)</h2>
    <table class="form-table">
        <tr>
            <th><label for="twitter">Twitter</label></th>
            <td>
                <input type="url" name="twitter" id="twitter"
                       value="<?php echo esc_attr(get_the_author_meta('twitter', $user->ID)); ?>"
                       class="regular-text"
                       placeholder="https://twitter.com/username" />
            </td>
        </tr>
        <tr>
            <th><label for="linkedin">LinkedIn</label></th>
            <td>
                <input type="url" name="linkedin" id="linkedin"
                       value="<?php echo esc_attr(get_the_author_meta('linkedin', $user->ID)); ?>"
                       class="regular-text"
                       placeholder="https://linkedin.com/in/username" />
            </td>
        </tr>
        <tr>
            <th><label for="facebook">Facebook</label></th>
            <td>
                <input type="url" name="facebook" id="facebook"
                       value="<?php echo esc_attr(get_the_author_meta('facebook', $user->ID)); ?>"
                       class="regular-text"
                       placeholder="https://facebook.com/username" />
            </td>
        </tr>
        <tr>
            <th>Schema Person</th>
            <td>
                <label>
                    <input type="checkbox"
                           name="geo_exclude_author_schema"
                           value="1"
                           <?php checked(get_user_meta($user->ID, 'geo_exclude_author_schema', true), '1'); ?>>
                    Exclure cet auteur du JSON-LD automatique (profil technique / parasite)
                </label>
                <p class="description">
                    Le plugin genere un schema Person pour l'auteur de chaque page.
                    Cochez pour les comptes techniques (ex : admin) ou quand une entite Person
                    dediee existe deja.
                </p>
            </td>
        </tr>
    </table>
    <?php
}

add_action('personal_options_update', 'geo_save_social_fields');
add_action('edit_user_profile_update', 'geo_save_social_fields');

function geo_save_social_fields($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    update_user_meta($user_id, 'twitter', esc_url_raw($_POST['twitter'] ?? ''));
    update_user_meta($user_id, 'linkedin', esc_url_raw($_POST['linkedin'] ?? ''));
    update_user_meta($user_id, 'facebook', esc_url_raw($_POST['facebook'] ?? ''));

    // Exclusion du schema Person automatique (checkbox absente du POST si decochee)
    if (!empty($_POST['geo_exclude_author_schema'])) {
        update_user_meta($user_id, 'geo_exclude_author_schema', '1');
    } else {
        delete_user_meta($user_id, 'geo_exclude_author_schema');
    }
}
