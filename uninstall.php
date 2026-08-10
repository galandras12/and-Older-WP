<?php
/**
 * Eltávolítás.
 *
 * Csak a plugin saját adatait töröljük. A globális termékattribútumokat
 * (méret, köret, szósz, feltét, allergén) szándékosan meghagyjuk: a meglévő
 * termékvariációk hivatkoznak rájuk, a törlésük vásárlási adatokat rontana el.
 *
 * @package AndOrderWP
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('and_order_wp_settings');
delete_option('and_order_wp_version');
delete_transient('and_order_wp_missing_wc');

$and_order_wp_meta_keys = array(
    '_and_order_prep_time',
    '_and_order_spice_level',
    '_and_order_allergens',
    '_and_order_featured_restaurant',
);

foreach ($and_order_wp_meta_keys as $and_order_wp_meta_key) {
    delete_post_meta_by_key($and_order_wp_meta_key);
}

unset($and_order_wp_meta_keys, $and_order_wp_meta_key);
