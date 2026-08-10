<?php
/**
 * Fő plugin osztály - betöltés és közös segédfüggvények.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP
{
    /**
     * @var And_Order_WP|null
     */
    private static $instance = null;

    /**
     * @var array<string,object>
     */
    private $modules = array();

    public static function instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('init', array($this, 'load_textdomain'));
        add_action('admin_notices', array($this, 'missing_woocommerce_notice'));

        if (!self::woocommerce_active()) {
            return;
        }

        $this->modules['admin']         = new And_Order_WP_Admin();
        $this->modules['product_data']  = new And_Order_WP_Product_Data();
        $this->modules['orders']        = new And_Order_WP_Orders();
        $this->modules['ajax_cart']     = new And_Order_WP_Ajax_Cart();
        $this->modules['blocks']        = new And_Order_WP_Blocks();
        $this->modules['floating_cart'] = new And_Order_WP_Floating_Cart();
    }

    /**
     * Egy betöltött modul lekérése.
     *
     * @param string $key Modul kulcsa.
     *
     * @return object|null
     */
    public function module(string $key)
    {
        return isset($this->modules[$key]) ? $this->modules[$key] : null;
    }

    public function load_textdomain(): void
    {
        load_plugin_textdomain('and-order-wp', false, dirname(plugin_basename(AND_ORDER_WP_FILE)) . '/languages');
    }

    /**
     * Aktív-e a WooCommerce.
     */
    public static function woocommerce_active(): bool
    {
        return class_exists('WooCommerce');
    }

    /**
     * Be van-e kapcsolva a HPOS (High-Performance Order Storage).
     */
    public static function hpos_enabled(): bool
    {
        return class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    }

    /**
     * A rendeléslista admin útvonala - HPOS-tól függően eltérő.
     */
    public static function orders_admin_path(): string
    {
        return self::hpos_enabled() ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
    }

    /**
     * A rendelés szerkesztő képernyő azonosítója - HPOS-tól függően eltérő.
     */
    public static function order_screen_id(): string
    {
        if (self::hpos_enabled() && function_exists('wc_get_page_screen_id')) {
            return wc_get_page_screen_id('shop-order');
        }

        return 'shop_order';
    }

    /**
     * A WooCommerce attribútumkezelő admin útvonala.
     */
    public static function attributes_admin_path(): string
    {
        return 'edit.php?post_type=product&page=product_attributes';
    }

    /**
     * A termékkategóriák admin útvonala.
     */
    public static function categories_admin_path(): string
    {
        return 'edit-tags.php?taxonomy=product_cat&post_type=product';
    }

    /**
     * Figyelmeztetés, ha a WooCommerce hiányzik.
     */
    public function missing_woocommerce_notice(): void
    {
        if (self::woocommerce_active()) {
            delete_transient('and_order_wp_missing_wc');

            return;
        }

        if (!current_user_can('activate_plugins')) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
            esc_html__('And Order WP', 'and-order-wp'),
            esc_html__('kizárólag WooCommerce-re épül. Kérjük, telepítsd és aktiváld a WooCommerce bővítményt.', 'and-order-wp')
        );
    }
}
