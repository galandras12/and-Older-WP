<?php
/**
 * Main plugin class.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP
{
    private static $instance = null;

    public static function instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function activate(): void
    {
        if (!class_exists('WooCommerce')) {
            set_transient('and_order_wp_missing_wc', true, 30);
        }

        self::create_default_attributes();
    }

    private function __construct()
    {
        add_action('before_woocommerce_init', array($this, 'declare_woocommerce_compatibility'));
        add_action('admin_notices', array($this, 'admin_notices'));
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('add_meta_boxes', array($this, 'register_order_meta_box'));
        add_action('woocommerce_admin_order_data_after_order_details', array($this, 'render_order_summary_panel'));
        add_action('woocommerce_product_data_panels', array($this, 'render_restaurant_product_fields'));
        add_action('woocommerce_process_product_meta', array($this, 'save_restaurant_product_fields'));
        add_filter('woocommerce_product_data_tabs', array($this, 'add_restaurant_product_tab'));
    }

    public function declare_woocommerce_compatibility(): void
    {
        if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
            Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', AND_ORDER_WP_FILE, true);
        }
    }

    public function admin_notices(): void
    {
        if (get_transient('and_order_wp_missing_wc') || !class_exists('WooCommerce')) {
            delete_transient('and_order_wp_missing_wc');
            echo '<div class="notice notice-error"><p><strong>And Order WP</strong> kizárólag WooCommerce-re épül. Kérjük, telepítsd és aktiváld a WooCommerce bővítményt.</p></div>';
        }
    }

    public function register_admin_menu(): void
    {
        add_menu_page(
            'And Order WP',
            'And Order WP',
            'manage_woocommerce',
            'and-order-wp',
            array($this, 'render_dashboard'),
            'dashicons-food',
            56
        );

        add_submenu_page('and-order-wp', 'Áttekintés', 'Áttekintés', 'manage_woocommerce', 'and-order-wp', array($this, 'render_dashboard'));
        add_submenu_page('and-order-wp', 'Menü kategóriák', 'Menü kategóriák', 'manage_woocommerce', 'edit-tags.php?taxonomy=product_cat&post_type=product');
        add_submenu_page('and-order-wp', 'Ételek és italok', 'Ételek és italok', 'manage_woocommerce', 'edit.php?post_type=product');
        add_submenu_page('and-order-wp', 'Variációk', 'Variációk', 'manage_woocommerce', 'product_attributes', array($this, 'render_variations_page'));
        add_submenu_page('and-order-wp', 'Rendelések', 'Rendelések', 'manage_woocommerce', 'admin.php?page=wc-orders');
    }

    public function enqueue_admin_assets(string $hook): void
    {
        if (false === strpos($hook, 'and-order-wp')) {
            return;
        }

        wp_enqueue_style('and-order-wp-admin', AND_ORDER_WP_URL . 'assets/css/admin.css', array(), AND_ORDER_WP_VERSION);
        wp_enqueue_script('and-order-wp-admin', AND_ORDER_WP_URL . 'assets/js/admin.js', array(), AND_ORDER_WP_VERSION, true);
    }

    public function render_dashboard(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $orders_today = $this->count_orders('today');
        $processing = function_exists('wc_orders_count') ? wc_orders_count('processing') : 0;
        $products = wp_count_posts('product');
        $categories = wp_count_terms('product_cat', array('hide_empty' => false));
        ?>
        <div class="wrap and-order-wrap">
            <section class="and-order-hero">
                <div>
                    <p class="and-order-eyebrow">WooCommerce éttermi rendeléskezelő</p>
                    <h1>And Order WP</h1>
                    <p>Gyors menüépítés, képes kategóriák, választható variációk és konyhai rendelési áttekintés egy modern admin felületen.</p>
                    <div class="and-order-actions">
                        <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=product')); ?>">Új étel felvétele</a>
                        <a class="button" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=product_cat&post_type=product')); ?>">Kategóriák kezelése</a>
                    </div>
                </div>
            </section>

            <section class="and-order-stats">
                <?php $this->stat_card('Mai rendelések', (string) $orders_today, 'dashicons-cart'); ?>
                <?php $this->stat_card('Feldolgozás alatt', (string) $processing, 'dashicons-clock'); ?>
                <?php $this->stat_card('Menüelemek', isset($products->publish) ? (string) $products->publish : '0', 'dashicons-carrot'); ?>
                <?php $this->stat_card('Kategóriák', is_wp_error($categories) ? '0' : (string) $categories, 'dashicons-category'); ?>
            </section>

            <section class="and-order-grid">
                <?php $this->feature_card('Képes menü kategóriák', 'WooCommerce termékkategóriákra épül, kategóriaképpel és rendezhető menüstruktúrával.', 'edit-tags.php?taxonomy=product_cat&post_type=product'); ?>
                <?php $this->feature_card('Választható variációk', 'Méret, köret, szósz, feltét és allergén jelölések WooCommerce attribútumokkal és variációkkal.', 'admin.php?page=product_attributes'); ?>
                <?php $this->feature_card('Konyhai rendelésfókusz', 'Rendelési megjegyzések, fizetés, státusz és tételösszetevők gyors admin áttekintése.', 'admin.php?page=wc-orders'); ?>
                <?php $this->feature_card('Éttermi termékadatok', 'Elkészítési idő, csípősség, allergének és kiemelt ajánlat mezők minden ételhez.', 'edit.php?post_type=product'); ?>
            </section>
        </div>
        <?php
    }

    public function render_variations_page(): void
    {
        wp_safe_redirect(admin_url('edit.php?post_type=product&page=product_attributes'));
        exit;
    }

    public function register_order_meta_box(): void
    {
        add_meta_box('and-order-wp-kitchen', 'And Order WP - Konyhai összegzés', array($this, 'render_order_meta_box'), 'shop_order', 'side', 'high');
    }

    public function render_order_meta_box($post): void
    {
        $order = wc_get_order($post->ID);
        if (!$order) {
            return;
        }

        echo '<div class="and-order-kitchen-box">';
        echo '<p><strong>Állapot:</strong> ' . esc_html(wc_get_order_status_name($order->get_status())) . '</p>';
        echo '<p><strong>Fizetés:</strong> ' . esc_html($order->get_payment_method_title()) . '</p>';
        echo '<p><strong>Megjegyzés:</strong> ' . esc_html($order->get_customer_note() ?: 'Nincs') . '</p>';
        echo '<ul>';
        foreach ($order->get_items() as $item) {
            echo '<li>' . esc_html($item->get_quantity() . ' × ' . $item->get_name()) . '</li>';
        }
        echo '</ul></div>';
    }

    public function render_order_summary_panel($order): void
    {
        if (!$order instanceof WC_Order) {
            return;
        }

        echo '<div class="and-order-inline-summary"><h3>And Order WP konyhai infó</h3><p>Rendelési megjegyzés: ' . esc_html($order->get_customer_note() ?: 'Nincs megjegyzés') . '</p></div>';
    }

    public function add_restaurant_product_tab(array $tabs): array
    {
        $tabs['and_order_wp'] = array(
            'label' => 'Éttermi adatok',
            'target' => 'and_order_wp_product_data',
            'class' => array('show_if_simple', 'show_if_variable'),
            'priority' => 21,
        );

        return $tabs;
    }

    public function render_restaurant_product_fields(): void
    {
        echo '<div id="and_order_wp_product_data" class="panel woocommerce_options_panel hidden">';
        woocommerce_wp_text_input(array('id' => '_and_order_prep_time', 'label' => 'Elkészítési idő (perc)', 'type' => 'number', 'custom_attributes' => array('min' => '0', 'step' => '1')));
        woocommerce_wp_select(array('id' => '_and_order_spice_level', 'label' => 'Csípősség', 'options' => array('none' => 'Nem csípős', 'mild' => 'Enyhe', 'medium' => 'Közepes', 'hot' => 'Erős')));
        woocommerce_wp_text_input(array('id' => '_and_order_allergens', 'label' => 'Allergének', 'description' => 'Pl.: glutén, tej, tojás, mogyoró'));
        woocommerce_wp_checkbox(array('id' => '_and_order_featured_restaurant', 'label' => 'Éttermi ajánlatként kiemelve'));
        echo '</div>';
    }

    public function save_restaurant_product_fields(int $post_id): void
    {
        $fields = array('_and_order_prep_time', '_and_order_spice_level', '_and_order_allergens', '_and_order_featured_restaurant');
        foreach ($fields as $field) {
            $value = isset($_POST[$field]) ? wc_clean(wp_unslash($_POST[$field])) : '';
            update_post_meta($post_id, $field, $value);
        }
    }

    private static function create_default_attributes(): void
    {
        if (!function_exists('wc_create_attribute')) {
            return;
        }

        $attributes = array(
            'meret' => 'Méret',
            'koret' => 'Köret',
            'szosz' => 'Szósz',
            'feltet' => 'Feltét',
            'allergen' => 'Allergén jelölés',
        );

        foreach ($attributes as $slug => $name) {
            if (!taxonomy_exists('pa_' . $slug)) {
                wc_create_attribute(array('name' => $name, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false));
            }
        }
    }

    private function count_orders(string $range): int
    {
        if (!function_exists('wc_get_orders')) {
            return 0;
        }

        $orders = wc_get_orders(array('limit' => -1, 'return' => 'ids', 'date_created' => 'today' === $range ? '>=' . strtotime('today') : ''));
        return is_array($orders) ? count($orders) : 0;
    }

    private function stat_card(string $label, string $value, string $icon): void
    {
        echo '<article class="and-order-card and-order-stat"><span class="dashicons ' . esc_attr($icon) . '"></span><div><strong>' . esc_html($value) . '</strong><p>' . esc_html($label) . '</p></div></article>';
    }

    private function feature_card(string $title, string $body, string $admin_path): void
    {
        echo '<article class="and-order-card"><h2>' . esc_html($title) . '</h2><p>' . esc_html($body) . '</p><a href="' . esc_url(admin_url($admin_path)) . '">Megnyitás</a></article>';
    }
}
