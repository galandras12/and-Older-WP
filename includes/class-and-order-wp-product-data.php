<?php
/**
 * Éttermi termékadatok: admin mezők, mentés és frontend megjelenítés.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Product_Data
{
    public const META_PREP_TIME = '_and_order_prep_time';
    public const META_SPICE     = '_and_order_spice_level';
    public const META_ALLERGENS = '_and_order_allergens';
    public const META_FEATURED  = '_and_order_featured_restaurant';

    public function __construct()
    {
        // Admin.
        add_filter('woocommerce_product_data_tabs', array($this, 'add_product_tab'));
        add_action('woocommerce_product_data_panels', array($this, 'render_product_fields'));
        add_action('woocommerce_process_product_meta', array($this, 'save_product_fields'));
        add_filter('manage_edit-product_columns', array($this, 'add_admin_column'), 20);
        add_action('manage_product_posts_custom_column', array($this, 'render_admin_column'), 10, 2);

        // Frontend.
        add_action('woocommerce_single_product_summary', array($this, 'render_single_product_meta'), 25);
        add_action('woocommerce_after_shop_loop_item_title', array($this, 'render_loop_badges'), 6);
        add_filter('woocommerce_get_item_data', array($this, 'add_cart_item_data'), 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_order_item_meta'), 10, 4);
    }

    /**
     * Csípősségi szintek.
     *
     * @return array<string,string>
     */
    public static function spice_levels(): array
    {
        return array(
            'none'   => __('Nem csípős', 'and-order-wp'),
            'mild'   => __('Enyhe', 'and-order-wp'),
            'medium' => __('Közepes', 'and-order-wp'),
            'hot'    => __('Erős', 'and-order-wp'),
        );
    }

    /* ---------------------------------------------------------------------
     * Admin
     * ------------------------------------------------------------------ */

    /**
     * @param array<string,array> $tabs Termékadat fülek.
     *
     * @return array<string,array>
     */
    public function add_product_tab(array $tabs): array
    {
        $tabs['and_order_wp'] = array(
            'label'    => __('Éttermi adatok', 'and-order-wp'),
            'target'   => 'and_order_wp_product_data',
            'class'    => array('show_if_simple', 'show_if_variable'),
            'priority' => 21,
        );

        return $tabs;
    }

    public function render_product_fields(): void
    {
        echo '<div id="and_order_wp_product_data" class="panel woocommerce_options_panel hidden">';

        wp_nonce_field('and_order_wp_save_product', 'and_order_wp_product_nonce');

        woocommerce_wp_text_input(
            array(
                'id'                => self::META_PREP_TIME,
                'label'             => __('Elkészítési idő (perc)', 'and-order-wp'),
                'type'              => 'number',
                'custom_attributes' => array('min' => '0', 'step' => '1'),
            )
        );

        woocommerce_wp_select(
            array(
                'id'      => self::META_SPICE,
                'label'   => __('Csípősség', 'and-order-wp'),
                'options' => self::spice_levels(),
            )
        );

        woocommerce_wp_text_input(
            array(
                'id'          => self::META_ALLERGENS,
                'label'       => __('Allergének', 'and-order-wp'),
                'description' => __('Vesszővel elválasztva, pl.: glutén, tej, tojás, mogyoró', 'and-order-wp'),
                'desc_tip'    => true,
            )
        );

        woocommerce_wp_checkbox(
            array(
                'id'    => self::META_FEATURED,
                'label' => __('Éttermi ajánlatként kiemelve', 'and-order-wp'),
            )
        );

        echo '</div>';
    }

    /**
     * Termékmezők mentése.
     *
     * A WooCommerce a `WC_Admin_Meta_Boxes::save_meta_boxes()` felől már
     * ellenőrizte a nonce-t és a jogosultságot, de saját nonce-szal is védjük
     * arra az esetre, ha más kód hívná meg a hookot.
     *
     * @param int $post_id Termék azonosítója.
     */
    public function save_product_fields($post_id): void
    {
        $post_id = (int) $post_id;

        if (!isset($_POST['and_order_wp_product_nonce'])) {
            return;
        }

        $nonce = sanitize_text_field(wp_unslash($_POST['and_order_wp_product_nonce']));

        if (!wp_verify_nonce($nonce, 'and_order_wp_save_product') || !current_user_can('edit_post', $post_id)) {
            return;
        }

        $prep_time = isset($_POST[self::META_PREP_TIME]) ? absint(wp_unslash($_POST[self::META_PREP_TIME])) : 0;
        update_post_meta($post_id, self::META_PREP_TIME, $prep_time > 0 ? (string) $prep_time : '');

        $spice = isset($_POST[self::META_SPICE]) ? sanitize_key(wp_unslash($_POST[self::META_SPICE])) : 'none';
        update_post_meta($post_id, self::META_SPICE, array_key_exists($spice, self::spice_levels()) ? $spice : 'none');

        $allergens = isset($_POST[self::META_ALLERGENS]) ? wc_clean(wp_unslash($_POST[self::META_ALLERGENS])) : '';
        update_post_meta($post_id, self::META_ALLERGENS, is_string($allergens) ? $allergens : '');

        $featured = isset($_POST[self::META_FEATURED]) && 'yes' === $_POST[self::META_FEATURED] ? 'yes' : 'no';
        update_post_meta($post_id, self::META_FEATURED, $featured);
    }

    /**
     * @param array<string,string> $columns Terméklista oszlopai.
     *
     * @return array<string,string>
     */
    public function add_admin_column(array $columns): array
    {
        $inserted = array();

        foreach ($columns as $key => $label) {
            $inserted[$key] = $label;

            if ('price' === $key) {
                $inserted['and_order_restaurant'] = __('Éttermi adatok', 'and-order-wp');
            }
        }

        if (!isset($inserted['and_order_restaurant'])) {
            $inserted['and_order_restaurant'] = __('Éttermi adatok', 'and-order-wp');
        }

        return $inserted;
    }

    /**
     * @param string $column  Oszlop kulcsa.
     * @param int    $post_id Termék azonosítója.
     */
    public function render_admin_column($column, $post_id): void
    {
        if ('and_order_restaurant' !== $column) {
            return;
        }

        $parts = array();
        $data  = self::get_meta((int) $post_id);

        if ('' !== $data['prep_time']) {
            /* translators: %s: elkészítési idő percben */
            $parts[] = sprintf(__('%s perc', 'and-order-wp'), $data['prep_time']);
        }

        if ('none' !== $data['spice'] && isset(self::spice_levels()[$data['spice']])) {
            $parts[] = self::spice_levels()[$data['spice']];
        }

        if ('' !== $data['allergens']) {
            /* translators: %s: allergének felsorolása */
            $parts[] = sprintf(__('Allergének: %s', 'and-order-wp'), $data['allergens']);
        }

        if ('yes' === $data['featured']) {
            $parts[] = __('★ Kiemelt ajánlat', 'and-order-wp');
        }

        echo $parts ? esc_html(implode(' · ', $parts)) : '<span aria-hidden="true">&mdash;</span>';
    }

    /* ---------------------------------------------------------------------
     * Frontend
     * ------------------------------------------------------------------ */

    /**
     * Egy termék éttermi metaadatai.
     *
     * @param int $product_id Termék azonosítója.
     *
     * @return array{prep_time:string,spice:string,allergens:string,featured:string}
     */
    public static function get_meta(int $product_id): array
    {
        return array(
            'prep_time' => (string) get_post_meta($product_id, self::META_PREP_TIME, true),
            'spice'     => (string) get_post_meta($product_id, self::META_SPICE, true) ?: 'none',
            'allergens' => (string) get_post_meta($product_id, self::META_ALLERGENS, true),
            'featured'  => 'yes' === get_post_meta($product_id, self::META_FEATURED, true) ? 'yes' : 'no',
        );
    }

    private function display_enabled(): bool
    {
        return And_Order_WP_Settings::is_enabled('show_product_meta');
    }

    /**
     * Éttermi adatblokk a termékoldalon.
     */
    public function render_single_product_meta(): void
    {
        global $product;

        if (!$this->display_enabled() || !$product instanceof WC_Product) {
            return;
        }

        $data   = self::get_meta($product->get_id());
        $levels = self::spice_levels();
        $rows   = array();

        if ('' !== $data['prep_time']) {
            /* translators: %s: elkészítési idő percben */
            $rows[__('Elkészítési idő', 'and-order-wp')] = sprintf(__('kb. %s perc', 'and-order-wp'), $data['prep_time']);
        }

        if ('none' !== $data['spice'] && isset($levels[$data['spice']])) {
            $rows[__('Csípősség', 'and-order-wp')] = $levels[$data['spice']];
        }

        if ('' !== $data['allergens']) {
            $rows[__('Allergének', 'and-order-wp')] = $data['allergens'];
        }

        if (!$rows) {
            return;
        }

        echo '<div class="and-order-product-meta">';
        echo '<ul>';
        foreach ($rows as $label => $value) {
            printf('<li><span>%1$s</span><strong>%2$s</strong></li>', esc_html($label), esc_html($value));
        }
        echo '</ul>';
        echo '</div>';
    }

    /**
     * Kiemelt ajánlat jelölés a terméklistákban.
     */
    public function render_loop_badges(): void
    {
        global $product;

        if (!$this->display_enabled() || !$product instanceof WC_Product) {
            return;
        }

        $data = self::get_meta($product->get_id());

        if ('yes' !== $data['featured']) {
            return;
        }

        printf('<span class="and-order-badge-featured">%s</span>', esc_html__('Ajánlatunk', 'and-order-wp'));
    }

    /**
     * Éttermi adatok a kosártételek alatt.
     *
     * @param array<int,array<string,string>> $item_data Meglévő tételadatok.
     * @param array<string,mixed>             $cart_item Kosártétel.
     *
     * @return array<int,array<string,string>>
     */
    public function add_cart_item_data($item_data, $cart_item): array
    {
        $item_data = is_array($item_data) ? $item_data : array();

        if (!$this->display_enabled() || empty($cart_item['product_id'])) {
            return $item_data;
        }

        $data = self::get_meta((int) $cart_item['product_id']);

        if ('' !== $data['allergens']) {
            $item_data[] = array(
                'key'     => __('Allergének', 'and-order-wp'),
                'value'   => $data['allergens'],
                'display' => '',
            );
        }

        return $item_data;
    }

    /**
     * Az allergéneket a rendelési tételre is rámentjük, hogy a konyha
     * utólag is lássa őket, akkor is, ha a termék közben módosul.
     *
     * @param WC_Order_Item_Product $item          Rendelési tétel.
     * @param string                $cart_item_key Kosártétel kulcsa.
     * @param array<string,mixed>   $values        Kosártétel adatai.
     * @param WC_Order              $order         Rendelés.
     */
    public function add_order_item_meta($item, $cart_item_key, $values, $order): void
    {
        if (!$item instanceof WC_Order_Item_Product || empty($values['product_id'])) {
            return;
        }

        $data = self::get_meta((int) $values['product_id']);

        if ('' !== $data['allergens']) {
            // Látható, olvasható kulcs a vevőnek és a számlán.
            $item->add_meta_data(__('Allergének', 'and-order-wp'), $data['allergens'], true);
            // Rejtett, nyelvfüggetlen kulcs a konyhai összegzőnek.
            $item->add_meta_data(self::META_ALLERGENS, $data['allergens'], true);
        }

        if ('' !== $data['prep_time']) {
            $item->add_meta_data(self::META_PREP_TIME, $data['prep_time'], true);
        }
    }
}
