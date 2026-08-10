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
        add_filter('load_textdomain_mofile', array($this, 'fallback_mofile'), 10, 2);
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

    public const TEXT_DOMAIN = 'and-order-wp';

    /**
     * Nyelvi változatok, amelyekhez fordítást szállítunk.
     *
     * @return array<string,string> Nyelvkód => szállított területi beállítás.
     */
    public static function shipped_locales(): array
    {
        return array(
            'en' => 'en_US',
            'de' => 'de_DE',
            'fr' => 'fr_FR',
            'ro' => 'ro_RO',
            'sk' => 'sk_SK',
            'pl' => 'pl_PL',
        );
    }

    public function load_textdomain(): void
    {
        load_plugin_textdomain(self::TEXT_DOMAIN, false, dirname(plugin_basename(AND_ORDER_WP_FILE)) . '/languages');
    }

    /**
     * Nyelvi változatok visszavezetése a szállított alapnyelvre.
     *
     * A WordPress a pontos területi beállítás fájlját keresi, és nem esik vissza
     * magától az alapnyelvre: `de_AT` esetén nem próbálja a `de_DE`-t. Ezért az
     * osztrák, svájci, belga, kanadai, brit stb. változatoknál a megfelelő
     * alapnyelvi fordításunkra irányítunk.
     *
     * @param string $mofile A betöltendő .mo fájl útvonala.
     * @param string $domain A szövegtartomány.
     *
     * @return string
     */
    public function fallback_mofile($mofile, $domain): string
    {
        $mofile = (string) $mofile;

        if (self::TEXT_DOMAIN !== $domain || is_readable($mofile)) {
            return $mofile;
        }

        if (!preg_match('/' . preg_quote(self::TEXT_DOMAIN, '/') . '-([A-Za-z0-9_@-]+)\.mo$/', $mofile, $matches)) {
            return $mofile;
        }

        $locale  = $matches[1];
        $shipped = self::shipped_locales();

        // A pontosan szállított területi beállításokhoz nincs mit visszavezetni.
        if (in_array($locale, $shipped, true)) {
            return $mofile;
        }

        $language = strtolower(strtok($locale, '_-'));

        if (!isset($shipped[$language])) {
            return $mofile;
        }

        $candidate = AND_ORDER_WP_PATH . 'languages/' . self::TEXT_DOMAIN . '-' . $shipped[$language] . '.mo';

        return is_readable($candidate) ? $candidate : $mofile;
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

        // Egyben tartott mondat: darabokra bontva a más szórendű nyelveken
        // fordíthatatlan lenne.
        $message = sprintf(
            /* translators: %s: a bővítmény neve, félkövéren */
            __('A(z) %s kizárólag WooCommerce-re épül. Kérjük, telepítsd és aktiváld a WooCommerce bővítményt.', 'and-order-wp'),
            '<strong>And Order WP</strong>'
        );

        printf('<div class="notice notice-error"><p>%s</p></div>', wp_kses_post($message));
    }
}
