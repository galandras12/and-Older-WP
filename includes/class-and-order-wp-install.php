<?php
/**
 * Aktiválás / deaktiválás.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Install
{
    /**
     * Alapértelmezett éttermi attribútumok és értékeik.
     *
     * A megnevezések a webhely nyelvén jönnek létre. A kulcsok (attribútum
     * slugok) szándékosan változatlanok maradnak, hogy a már működő
     * webáruházakban ne keletkezzenek párhuzamos attribútumok.
     *
     * @return array<string,array{label:string,terms:array<int,string>}>
     */
    public static function default_attributes(): array
    {
        return array(
            'meret'    => array(
                'label' => __('Méret', 'and-order-wp'),
                'terms' => array(
                    __('Kicsi', 'and-order-wp'),
                    __('Közepes', 'and-order-wp'),
                    __('Nagy', 'and-order-wp'),
                    __('Családi', 'and-order-wp'),
                ),
            ),
            'koret'    => array(
                'label' => __('Köret', 'and-order-wp'),
                'terms' => array(
                    __('Hasábburgonya', 'and-order-wp'),
                    __('Steak burgonya', 'and-order-wp'),
                    __('Rizs', 'and-order-wp'),
                    __('Párolt zöldség', 'and-order-wp'),
                    __('Friss saláta', 'and-order-wp'),
                ),
            ),
            'szosz'    => array(
                'label' => __('Szósz', 'and-order-wp'),
                'terms' => array(
                    __('Ketchup', 'and-order-wp'),
                    __('Majonéz', 'and-order-wp'),
                    __('Fokhagymás', 'and-order-wp'),
                    __('Csípős chili', 'and-order-wp'),
                    __('BBQ', 'and-order-wp'),
                    __('Tartár', 'and-order-wp'),
                ),
            ),
            'feltet'   => array(
                'label' => __('Feltét', 'and-order-wp'),
                'terms' => array(
                    __('Extra sajt', 'and-order-wp'),
                    __('Bacon', 'and-order-wp'),
                    __('Tükörtojás', 'and-order-wp'),
                    __('Jalapeño', 'and-order-wp'),
                    __('Lilahagyma', 'and-order-wp'),
                ),
            ),
            'allergen' => array(
                'label' => __('Allergén jelölés', 'and-order-wp'),
                'terms' => array(
                    __('Glutén', 'and-order-wp'),
                    __('Tej', 'and-order-wp'),
                    __('Tojás', 'and-order-wp'),
                    __('Mogyoró', 'and-order-wp'),
                    __('Szója', 'and-order-wp'),
                    __('Hal', 'and-order-wp'),
                    __('Zeller', 'and-order-wp'),
                    __('Mustár', 'and-order-wp'),
                ),
            ),
        );
    }

    /**
     * Aktiváláskor futó lépések.
     */
    public static function activate(): void
    {
        if (!class_exists('WooCommerce')) {
            set_transient('and_order_wp_missing_wc', 1, MINUTE_IN_SECONDS);

            return;
        }

        add_option(And_Order_WP_Settings::OPTION, And_Order_WP_Settings::defaults());
        self::create_default_attributes();
        update_option('and_order_wp_version', AND_ORDER_WP_VERSION);
    }

    /**
     * Deaktiváláskor futó lépések - csak átmeneti adatokat takarítunk.
     */
    public static function deactivate(): void
    {
        delete_transient('and_order_wp_missing_wc');
    }

    /**
     * Globális attribútumok és alapértelmezett értékeik létrehozása.
     *
     * Az újonnan létrehozott attribútum taxonómiáját a WooCommerce csak a
     * következő kérés `init` hookján regisztrálja, ezért a termek beszúrása
     * előtt kézzel regisztráljuk.
     */
    public static function create_default_attributes(): void
    {
        if (!function_exists('wc_create_attribute')) {
            return;
        }

        foreach (self::default_attributes() as $slug => $attribute) {
            $taxonomy = wc_attribute_taxonomy_name($slug);

            if (!taxonomy_exists($taxonomy)) {
                $created = wc_create_attribute(
                    array(
                        'name'         => $attribute['label'],
                        'slug'         => $slug,
                        'type'         => 'select',
                        'order_by'     => 'menu_order',
                        'has_archives' => false,
                    )
                );

                if (is_wp_error($created)) {
                    continue;
                }

                register_taxonomy(
                    $taxonomy,
                    array('product'),
                    array(
                        'hierarchical' => false,
                        'public'       => false,
                        'show_ui'      => false,
                        'query_var'    => false,
                        'rewrite'      => false,
                    )
                );
            }

            foreach ($attribute['terms'] as $term) {
                if (!term_exists($term, $taxonomy)) {
                    wp_insert_term($term, $taxonomy);
                }
            }
        }

        delete_transient('wc_attribute_taxonomies');

        if (function_exists('wc_get_attribute_taxonomies')) {
            wp_cache_delete('woocommerce_attribute_taxonomies', 'woocommerce-attributes');
        }
    }
}
