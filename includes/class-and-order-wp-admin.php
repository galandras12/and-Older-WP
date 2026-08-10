<?php
/**
 * Admin menü, vezérlőpult és beállítási felület.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Admin
{
    public const MENU_SLUG     = 'and-order-wp';
    public const SETTINGS_SLUG = 'and-order-wp-settings';
    public const OPTION_GROUP  = 'and_order_wp_settings_group';

    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_filter('plugin_action_links_' . plugin_basename(AND_ORDER_WP_FILE), array($this, 'plugin_action_links'));
    }

    /**
     * A vezérlőpult fülei.
     *
     * @return array<string,string>
     */
    public static function tabs(): array
    {
        return array(
            'general'       => __('Általános', 'and-order-wp'),
            'floating-cart' => __('Lebegő kosár', 'and-order-wp'),
            'status'        => __('Rendszerállapot', 'and-order-wp'),
        );
    }

    /**
     * Melyik beállítás melyik fülhöz tartozik.
     *
     * @return array<string,string>
     */
    public static function field_tabs(): array
    {
        return array(
            'ajax_add_to_cart'     => 'general',
            'block_add_to_cart'    => 'general',
            'fix_empty_cart_link'  => 'general',
            'force_cart_fragments' => 'general',
            'show_product_meta'    => 'general',
            'fc_enabled'           => 'floating-cart',
            'fc_shape'             => 'floating-cart',
            'fc_icon'              => 'floating-cart',
            'fc_button_color'      => 'floating-cart',
            'fc_icon_color'        => 'floating-cart',
            'fc_position'          => 'floating-cart',
            'fc_layout'            => 'floating-cart',
            'fc_show_badge'        => 'floating-cart',
        );
    }

    public function register_admin_menu(): void
    {
        add_menu_page(
            __('And Order WP', 'and-order-wp'),
            __('And Order WP', 'and-order-wp'),
            'manage_woocommerce',
            self::MENU_SLUG,
            array($this, 'render_dashboard'),
            'dashicons-food',
            56
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Áttekintés', 'and-order-wp'),
            __('Áttekintés', 'and-order-wp'),
            'manage_woocommerce',
            self::MENU_SLUG,
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Beállítások', 'and-order-wp'),
            __('Beállítások', 'and-order-wp'),
            'manage_woocommerce',
            self::SETTINGS_SLUG,
            array($this, 'render_settings_page')
        );

        // Linkek a natív WooCommerce képernyőkre.
        add_submenu_page(self::MENU_SLUG, __('Menü kategóriák', 'and-order-wp'), __('Menü kategóriák', 'and-order-wp'), 'manage_woocommerce', And_Order_WP::categories_admin_path());
        add_submenu_page(self::MENU_SLUG, __('Ételek és italok', 'and-order-wp'), __('Ételek és italok', 'and-order-wp'), 'manage_woocommerce', 'edit.php?post_type=product');
        add_submenu_page(self::MENU_SLUG, __('Variációk', 'and-order-wp'), __('Variációk', 'and-order-wp'), 'manage_woocommerce', And_Order_WP::attributes_admin_path());
        add_submenu_page(self::MENU_SLUG, __('Rendelések', 'and-order-wp'), __('Rendelések', 'and-order-wp'), 'manage_woocommerce', And_Order_WP::orders_admin_path());
    }

    /**
     * Gyorslink a plugin listában.
     *
     * @param array<int,string> $links Meglévő linkek.
     *
     * @return array<int,string>
     */
    public function plugin_action_links(array $links): array
    {
        array_unshift(
            $links,
            sprintf(
                '<a href="%s">%s</a>',
                esc_url(admin_url('admin.php?page=' . self::SETTINGS_SLUG)),
                esc_html__('Beállítások', 'and-order-wp')
            )
        );

        return $links;
    }

    public function register_settings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            And_Order_WP_Settings::OPTION,
            array(
                'type'              => 'array',
                'sanitize_callback' => array($this, 'sanitize_settings'),
                'default'           => And_Order_WP_Settings::defaults(),
            )
        );
    }

    /**
     * A rendszerállapot fül műveleteinek kezelése.
     *
     * A `admin_init` még a fejlécek kiküldése előtt fut, ezért itt biztonságos
     * az átirányítás - ellentétben egy oldalrenderelő callbackkel.
     */
    public function handle_admin_actions(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A nonce ellenőrzése közvetlenül alább történik.
        $action = isset($_GET['and_order_action']) ? sanitize_key(wp_unslash($_GET['and_order_action'])) : '';

        if ('rebuild_attributes' !== $action) {
            return;
        }

        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Nincs jogosultságod a művelethez.', 'and-order-wp'));
        }

        check_admin_referer('and_order_rebuild_attributes');

        And_Order_WP_Install::create_default_attributes();

        wp_safe_redirect(admin_url('admin.php?page=' . self::SETTINGS_SLUG . '&tab=status&and_order_done=1'));
        exit;
    }

    /**
     * Mentés előtti tisztítás.
     *
     * @param mixed $input Nyers bemenet.
     *
     * @return array<string,string>
     */
    public function sanitize_settings($input): array
    {
        $clean = And_Order_WP_Settings::sanitize($input);
        And_Order_WP_Settings::flush_cache();

        return $clean;
    }

    /**
     * Admin eszközök betöltése.
     *
     * A stíluslapra a saját oldalainkon kívül a termék- és rendelésképernyőn is
     * szükség van, mert ott jelennek meg a konyhai összegző dobozok.
     *
     * @param string $hook Aktuális admin oldal hook-ja.
     */
    public function enqueue_admin_assets($hook): void
    {
        $hook   = (string) $hook;
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        $is_plugin_page = false !== strpos($hook, self::MENU_SLUG);
        $is_wc_screen   = $screen && in_array($screen->id, array('product', 'edit-product', And_Order_WP::order_screen_id(), 'shop_order'), true);

        if (!$is_plugin_page && !$is_wc_screen) {
            return;
        }

        wp_enqueue_style('and-order-wp-admin', AND_ORDER_WP_URL . 'assets/css/admin.css', array(), AND_ORDER_WP_VERSION);

        if (!$is_plugin_page) {
            return;
        }

        $deps = array();

        if (self::SETTINGS_SLUG === $this->current_page()) {
            wp_enqueue_style('wp-color-picker');
            $deps = array('jquery', 'wp-color-picker');
        }

        wp_enqueue_script('and-order-wp-admin', AND_ORDER_WP_URL . 'assets/js/admin.js', $deps, AND_ORDER_WP_VERSION, true);
    }

    /**
     * Az aktuális admin oldal `page` paramétere.
     */
    private function current_page(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Csak megjelenítési döntéshez olvassuk.
        return isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    }

    /**
     * Az aktuális fül.
     */
    private function current_tab(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Csak megjelenítési döntéshez olvassuk.
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general';

        return array_key_exists($tab, self::tabs()) ? $tab : 'general';
    }

    /* ---------------------------------------------------------------------
     * Vezérlőpult
     * ------------------------------------------------------------------ */

    public function render_dashboard(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Nincs jogosultságod az oldal megtekintéséhez.', 'and-order-wp'));
        }

        $orders_today = $this->count_orders_today();
        $processing   = function_exists('wc_orders_count') ? (int) wc_orders_count('processing') : 0;
        $products     = wp_count_posts('product');
        $categories   = wp_count_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
        ?>
        <div class="wrap and-order-wrap">
            <section class="and-order-hero">
                <div>
                    <p class="and-order-eyebrow"><?php esc_html_e('WooCommerce éttermi rendeléskezelő', 'and-order-wp'); ?></p>
                    <h1><?php esc_html_e('And Order WP', 'and-order-wp'); ?></h1>
                    <p><?php esc_html_e('Gyors menüépítés, képes kategóriák, választható variációk, lebegő kosár és konyhai rendelési áttekintés egy modern admin felületen.', 'and-order-wp'); ?></p>
                    <div class="and-order-actions">
                        <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=product')); ?>"><?php esc_html_e('Új étel felvétele', 'and-order-wp'); ?></a>
                        <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=' . self::SETTINGS_SLUG)); ?>"><?php esc_html_e('Beállítások', 'and-order-wp'); ?></a>
                        <a class="button" href="<?php echo esc_url(admin_url(And_Order_WP::categories_admin_path())); ?>"><?php esc_html_e('Kategóriák kezelése', 'and-order-wp'); ?></a>
                    </div>
                </div>
            </section>

            <section class="and-order-stats">
                <?php
                $this->stat_card(__('Mai rendelések', 'and-order-wp'), (string) $orders_today, 'dashicons-cart');
                $this->stat_card(__('Feldolgozás alatt', 'and-order-wp'), (string) $processing, 'dashicons-clock');
                $this->stat_card(__('Menüelemek', 'and-order-wp'), isset($products->publish) ? (string) $products->publish : '0', 'dashicons-carrot');
                $this->stat_card(__('Kategóriák', 'and-order-wp'), is_wp_error($categories) ? '0' : (string) $categories, 'dashicons-category');
                ?>
            </section>

            <section class="and-order-grid">
                <?php
                $this->feature_card(
                    __('Képes menü kategóriák', 'and-order-wp'),
                    __('WooCommerce termékkategóriákra épül, kategóriaképpel és rendezhető menüstruktúrával.', 'and-order-wp'),
                    And_Order_WP::categories_admin_path()
                );
                $this->feature_card(
                    __('Választható variációk', 'and-order-wp'),
                    __('Méret, köret, szósz, feltét és allergén jelölések WooCommerce attribútumokkal és variációkkal.', 'and-order-wp'),
                    And_Order_WP::attributes_admin_path()
                );
                $this->feature_card(
                    __('Konyhai rendelésfókusz', 'and-order-wp'),
                    __('Rendelési megjegyzések, fizetés, státusz és tételösszetevők gyors admin áttekintése.', 'and-order-wp'),
                    And_Order_WP::orders_admin_path()
                );
                $this->feature_card(
                    __('Lebegő kosár', 'and-order-wp'),
                    __('Ki-be kapcsolható lebegő kosárgomb testreszabható formával, ikonnal, színnel és pozícióval.', 'and-order-wp'),
                    'admin.php?page=' . self::SETTINGS_SLUG . '&tab=floating-cart'
                );
                ?>
            </section>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * Beállítások
     * ------------------------------------------------------------------ */

    public function render_settings_page(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Nincs jogosultságod az oldal megtekintéséhez.', 'and-order-wp'));
        }

        $tab      = $this->current_tab();
        $settings = And_Order_WP_Settings::all();
        ?>
        <div class="wrap and-order-wrap and-order-settings">
            <h1 class="and-order-settings-title"><?php esc_html_e('And Order WP beállítások', 'and-order-wp'); ?></h1>

            <nav class="and-order-tabs">
                <?php foreach (self::tabs() as $slug => $label) : ?>
                    <a
                        class="and-order-tab<?php echo $slug === $tab ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url(admin_url('admin.php?page=' . self::SETTINGS_SLUG . '&tab=' . $slug)); ?>"
                    ><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>

            <?php if ('status' === $tab) : ?>
                <?php $this->render_status_tab(); ?>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
                    <?php
                    settings_fields(self::OPTION_GROUP);
                    $this->render_hidden_fields($tab, $settings);

                    if ('floating-cart' === $tab) {
                        $this->render_floating_cart_tab($settings);
                    } else {
                        $this->render_general_tab($settings);
                    }

                    submit_button(__('Beállítások mentése', 'and-order-wp'));
                    ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * A nem aktív füleken lévő mezők értékének átvitele, hogy a mentés ne
     * írja felül őket az alapértelmezettel.
     *
     * @param string               $tab      Aktuális fül.
     * @param array<string,string> $settings Aktuális beállítások.
     */
    private function render_hidden_fields(string $tab, array $settings): void
    {
        foreach (self::field_tabs() as $key => $field_tab) {
            if ($field_tab === $tab) {
                continue;
            }

            printf(
                '<input type="hidden" name="%1$s[%2$s]" value="%3$s" />',
                esc_attr(And_Order_WP_Settings::OPTION),
                esc_attr($key),
                esc_attr(isset($settings[$key]) ? $settings[$key] : '')
            );
        }
    }

    /**
     * @param array<string,string> $settings Aktuális beállítások.
     */
    private function render_general_tab(array $settings): void
    {
        ?>
        <div class="and-order-card and-order-panel">
            <h2><?php esc_html_e('Áruházi viselkedés', 'and-order-wp'); ?></h2>
            <p class="and-order-panel-lead"><?php esc_html_e('Ezek a kapcsolók a WooCommerce natív működését igazítják ki, hogy a terméklistákon megbízhatóan működjön az AJAX-os kosárba tétel.', 'and-order-wp'); ?></p>

            <table class="form-table" role="presentation">
                <tbody>
                <?php
                $this->checkbox_row(
                    'ajax_add_to_cart',
                    $settings,
                    __('AJAX „Kosárba teszem” a terméklistákon', 'and-order-wp'),
                    __('Bekapcsolja a WooCommerce AJAX-os kosárba tételét az áruház főoldalán és a kategórialistákon, betölti a szükséges szkripteket, és a hiányzó gombosztályokat is pótolja.', 'and-order-wp')
                );

                $this->checkbox_row(
                    'block_add_to_cart',
                    $settings,
                    __('Blokk termékgombok klasszikus AJAX módban', 'and-order-wp'),
                    __('A WooCommerce „Termék gomb” blokk (Termékgyűjtemény / Minden termék) az Interactivity API-ra és a Store API-ra épül. Ha ezek bármelyike nem töltődik be az oldaladon, a gomb kattintásra egyszerűen nem csinál semmit. Ez a kapcsoló a blokk gombjait a bevált klasszikus AJAX útvonalra állítja át.', 'and-order-wp')
                );

                $this->checkbox_row(
                    'fix_empty_cart_link',
                    $settings,
                    __('Üres kosár „Browse store” linkjének javítása', 'and-order-wp'),
                    __('A WooCommerce a Kosár oldal tartalmába beégeti a boltoldal akkori URL-jét. Ha később megváltoztatod a boltoldal állandó hivatkozását, a gomb a régi /shop útvonalra mutat. Ez a kapcsoló futásidőben a tényleges boltoldalra irányítja.', 'and-order-wp')
                );

                $this->checkbox_row(
                    'force_cart_fragments',
                    $settings,
                    __('Kosár-fragmentek kényszerítése', 'and-order-wp'),
                    __('Gondoskodik róla, hogy a wc-cart-fragments szkript betöltődjön. Enélkül a kosár tartalma nem frissül újratöltés nélkül (gyakori gyorsítótár-optimalizálási mellékhatás).', 'and-order-wp')
                );

                $this->checkbox_row(
                    'show_product_meta',
                    $settings,
                    __('Éttermi termékadatok megjelenítése a frontenden', 'and-order-wp'),
                    __('Az elkészítési idő, csípősség és allergének megjelennek a termékoldalon, a listákban pedig a kiemelt ajánlat jelölés.', 'and-order-wp')
                );
                ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * @param array<string,string> $settings Aktuális beállítások.
     */
    private function render_floating_cart_tab(array $settings): void
    {
        $shapes = array(
            'round'  => __('Kerek', 'and-order-wp'),
            'square' => __('Négyzetes', 'and-order-wp'),
        );

        $icons = array(
            'cart'    => __('Bevásárló kocsi', 'and-order-wp'),
            'bag'     => __('Bevásárló szatyor', 'and-order-wp'),
            'trolley' => __('Bevásárló troli', 'and-order-wp'),
        );

        $positions = array(
            'top-left'     => __('Bal felső sarok', 'and-order-wp'),
            'top-right'    => __('Jobb felső sarok', 'and-order-wp'),
            'bottom-left'  => __('Bal alsó sarok', 'and-order-wp'),
            'bottom-right' => __('Jobb alsó sarok', 'and-order-wp'),
        );

        $layouts = array(
            'list' => __('Tételes lista (csak szöveg és ár)', 'and-order-wp'),
            'grid' => __('Négyzetes rács (termékfotóval)', 'and-order-wp'),
        );
        ?>
        <div class="and-order-settings-layout">
            <div class="and-order-card and-order-panel">
                <h2><?php esc_html_e('Lebegő kosár', 'and-order-wp'); ?></h2>
                <p class="and-order-panel-lead"><?php esc_html_e('Egy lebegő gomb a képernyő választott sarkában, ami animációval nyitja ki a kosárpanelt. Minden művelet közvetlenül a WooCommerce kosárral kommunikál.', 'and-order-wp'); ?></p>

                <table class="form-table" role="presentation">
                    <tbody>
                    <?php
                    $this->checkbox_row(
                        'fc_enabled',
                        $settings,
                        __('Lebegő kosár bekapcsolása', 'and-order-wp'),
                        __('Ha kikapcsolod, a frontenden semmilyen jelölés és eszközfájl nem töltődik be.', 'and-order-wp')
                    );

                    $this->radio_row('fc_shape', $settings, $shapes, __('Gomb formája', 'and-order-wp'));
                    $this->radio_row('fc_icon', $settings, $icons, __('Ikon', 'and-order-wp'));
                    $this->color_row('fc_button_color', $settings, __('Gomb színe', 'and-order-wp'));
                    $this->color_row('fc_icon_color', $settings, __('Ikon színe', 'and-order-wp'));
                    $this->radio_row('fc_position', $settings, $positions, __('Elhelyezkedés', 'and-order-wp'), __('A panel a jobb oldali pozícióknál jobbról, a bal oldaliaknál balról csúszik be.', 'and-order-wp'));
                    $this->radio_row('fc_layout', $settings, $layouts, __('Kosár tartalmának elrendezése', 'and-order-wp'));

                    $this->checkbox_row(
                        'fc_show_badge',
                        $settings,
                        __('Tételszám buborék a gombon', 'and-order-wp'),
                        __('A kosárban lévő tételek darabszámát mutatja a gomb sarkában.', 'and-order-wp')
                    );
                    ?>
                    </tbody>
                </table>
            </div>

            <div class="and-order-card and-order-preview-card">
                <h2><?php esc_html_e('Élő előnézet', 'and-order-wp'); ?></h2>
                <p class="and-order-panel-lead"><?php esc_html_e('A beállítások azonnal frissülnek. A mentés után ugyanígy jelenik meg a frontenden.', 'and-order-wp'); ?></p>

                <div
                    class="and-order-preview"
                    data-shape="<?php echo esc_attr($settings['fc_shape']); ?>"
                    data-icon="<?php echo esc_attr($settings['fc_icon']); ?>"
                    data-position="<?php echo esc_attr($settings['fc_position']); ?>"
                    data-layout="<?php echo esc_attr($settings['fc_layout']); ?>"
                >
                    <div class="and-order-preview-screen">
                        <span class="and-order-preview-panel"></span>
                        <span
                            class="and-order-preview-button"
                            style="background:<?php echo esc_attr($settings['fc_button_color']); ?>;color:<?php echo esc_attr($settings['fc_icon_color']); ?>"
                        >
                            <?php foreach (array('cart', 'bag', 'trolley') as $icon_key) : ?>
                                <span class="and-order-preview-icon" data-icon="<?php echo esc_attr($icon_key); ?>">
                                    <?php echo And_Order_WP_Floating_Cart::icon_svg($icon_key); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fix, beégetett SVG jelölés. ?>
                                </span>
                            <?php endforeach; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_status_tab(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Csak visszajelzés megjelenítése.
        if (isset($_GET['and_order_done'])) {
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html__('Az éttermi attribútumok és alapértelmezett értékeik naprakészek.', 'and-order-wp')
            );
        }

        $rows = array(
            array(
                'label' => __('WooCommerce verzió', 'and-order-wp'),
                'value' => defined('WC_VERSION') ? WC_VERSION : __('ismeretlen', 'and-order-wp'),
                'ok'    => defined('WC_VERSION'),
            ),
            array(
                'label' => __('HPOS (nagy teljesítményű rendeléstárolás)', 'and-order-wp'),
                'value' => And_Order_WP::hpos_enabled() ? __('bekapcsolva', 'and-order-wp') : __('kikapcsolva (klasszikus tárolás)', 'and-order-wp'),
                'ok'    => true,
            ),
            array(
                'label' => __('HPOS kompatibilitás deklarálva', 'and-order-wp'),
                'value' => $this->hpos_declared() ? __('igen', 'and-order-wp') : __('nem', 'and-order-wp'),
                'ok'    => $this->hpos_declared(),
            ),
            array(
                'label' => __('WooCommerce AJAX kosárba tétel', 'and-order-wp'),
                'value' => 'yes' === get_option('woocommerce_enable_ajax_add_to_cart') ? __('bekapcsolva', 'and-order-wp') : __('kikapcsolva', 'and-order-wp'),
                'ok'    => 'yes' === get_option('woocommerce_enable_ajax_add_to_cart'),
            ),
            array(
                'label' => __('Adószámítás', 'and-order-wp'),
                'value' => wc_tax_enabled() ? __('bekapcsolva', 'and-order-wp') : __('kikapcsolva', 'and-order-wp'),
                'ok'    => true,
            ),
            array(
                'label' => __('Éttermi attribútumok', 'and-order-wp'),
                'value' => sprintf(
                    /* translators: 1: meglévő attribútumok száma, 2: elvárt attribútumok száma */
                    __('%1$d / %2$d létrehozva', 'and-order-wp'),
                    $this->existing_attribute_count(),
                    count(And_Order_WP_Install::default_attributes())
                ),
                'ok'    => $this->existing_attribute_count() === count(And_Order_WP_Install::default_attributes()),
            ),
        );
        ?>
        <div class="and-order-card and-order-panel">
            <h2><?php esc_html_e('Rendszerállapot', 'and-order-wp'); ?></h2>
            <table class="and-order-status-table">
                <tbody>
                <?php foreach ($rows as $row) : ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($row['label']); ?></th>
                        <td>
                            <span class="and-order-pill <?php echo $row['ok'] ? 'is-ok' : 'is-warn'; ?>">
                                <?php echo esc_html($row['value']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <p>
                <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::SETTINGS_SLUG . '&tab=status&and_order_action=rebuild_attributes'), 'and_order_rebuild_attributes')); ?>">
                    <?php esc_html_e('Hiányzó attribútumok pótlása', 'and-order-wp'); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Deklarálva van-e a HPOS kompatibilitás - a rendszerállapot fülhöz.
     */
    private function hpos_declared(): bool
    {
        if (!class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            return false;
        }

        $plugins = \Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_plugins_for_feature('custom_order_tables', true);

        return isset($plugins['compatible']) && in_array(plugin_basename(AND_ORDER_WP_FILE), (array) $plugins['compatible'], true);
    }

    /**
     * Hány éttermi attribútum létezik már.
     */
    private function existing_attribute_count(): int
    {
        $count = 0;

        foreach (array_keys(And_Order_WP_Install::default_attributes()) as $slug) {
            if (taxonomy_exists(wc_attribute_taxonomy_name($slug))) {
                ++$count;
            }
        }

        return $count;
    }

    /* ---------------------------------------------------------------------
     * Mezőrenderelők
     * ------------------------------------------------------------------ */

    /**
     * @param string               $key         Beállítás kulcsa.
     * @param array<string,string> $settings    Aktuális beállítások.
     * @param string               $label       Címke.
     * @param string               $description Leírás.
     */
    private function checkbox_row(string $key, array $settings, string $label, string $description = ''): void
    {
        $name = And_Order_WP_Settings::OPTION . '[' . $key . ']';
        ?>
        <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <td>
                <input type="hidden" name="<?php echo esc_attr($name); ?>" value="no" />
                <label class="and-order-switch">
                    <input
                        type="checkbox"
                        name="<?php echo esc_attr($name); ?>"
                        value="yes"
                        <?php checked('yes', isset($settings[$key]) ? $settings[$key] : 'no'); ?>
                    />
                    <span class="and-order-switch-track"><span class="and-order-switch-thumb"></span></span>
                </label>
                <?php if ('' !== $description) : ?>
                    <p class="description"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    /**
     * @param string               $key         Beállítás kulcsa.
     * @param array<string,string> $settings    Aktuális beállítások.
     * @param array<string,string> $options     Választható értékek.
     * @param string               $label       Címke.
     * @param string               $description Leírás.
     */
    private function radio_row(string $key, array $settings, array $options, string $label, string $description = ''): void
    {
        $name    = And_Order_WP_Settings::OPTION . '[' . $key . ']';
        $current = isset($settings[$key]) ? $settings[$key] : '';
        ?>
        <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <td>
                <div class="and-order-choice-group">
                    <?php foreach ($options as $value => $option_label) : ?>
                        <label class="and-order-choice<?php echo $value === $current ? ' is-active' : ''; ?>">
                            <input
                                type="radio"
                                name="<?php echo esc_attr($name); ?>"
                                value="<?php echo esc_attr($value); ?>"
                                data-preview-key="<?php echo esc_attr($key); ?>"
                                <?php checked($value, $current); ?>
                            />
                            <span><?php echo esc_html($option_label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if ('' !== $description) : ?>
                    <p class="description"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    /**
     * @param string               $key      Beállítás kulcsa.
     * @param array<string,string> $settings Aktuális beállítások.
     * @param string               $label    Címke.
     */
    private function color_row(string $key, array $settings, string $label): void
    {
        ?>
        <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <td>
                <input
                    type="text"
                    class="and-order-color-field"
                    name="<?php echo esc_attr(And_Order_WP_Settings::OPTION . '[' . $key . ']'); ?>"
                    value="<?php echo esc_attr(isset($settings[$key]) ? $settings[$key] : ''); ?>"
                    data-preview-key="<?php echo esc_attr($key); ?>"
                    data-default-color="<?php echo esc_attr(And_Order_WP_Settings::defaults()[$key]); ?>"
                />
            </td>
        </tr>
        <?php
    }

    /* ---------------------------------------------------------------------
     * Segédek
     * ------------------------------------------------------------------ */

    /**
     * A mai rendelések száma a WordPress időzónája szerint.
     *
     * Számláló lekérdezést használunk (`paginate`), nem az összes azonosító
     * betöltését - forgalmas étteremnél az utóbbi feleslegesen drága lenne.
     */
    private function count_orders_today(): int
    {
        if (!function_exists('wc_get_orders')) {
            return 0;
        }

        try {
            $start = new DateTimeImmutable('today', wp_timezone());
        } catch (Exception $e) {
            return 0;
        }

        $result = wc_get_orders(
            array(
                'limit'        => 1,
                'paginate'     => true,
                'return'       => 'ids',
                'date_created' => '>=' . $start->getTimestamp(),
            )
        );

        return is_object($result) && isset($result->total) ? (int) $result->total : 0;
    }

    private function stat_card(string $label, string $value, string $icon): void
    {
        printf(
            '<article class="and-order-card and-order-stat"><span class="dashicons %1$s"></span><div><strong>%2$s</strong><p>%3$s</p></div></article>',
            esc_attr($icon),
            esc_html($value),
            esc_html($label)
        );
    }

    private function feature_card(string $title, string $body, string $admin_path): void
    {
        printf(
            '<article class="and-order-card"><h2>%1$s</h2><p>%2$s</p><a href="%3$s">%4$s</a></article>',
            esc_html($title),
            esc_html($body),
            esc_url(admin_url($admin_path)),
            esc_html__('Megnyitás', 'and-order-wp')
        );
    }
}
