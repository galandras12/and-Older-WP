<?php
/**
 * Lebegő kosár - frontend jelölés, WooCommerce fragmentek és kosárműveletek.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Floating_Cart
{
    public const NONCE_ACTION = 'and-order-wp-floating-cart';

    public function __construct()
    {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_footer', array($this, 'render'), 20);

        // A WooCommerce minden AJAX kosárművelet után lecseréli a fragmenteket,
        // így a panel a natív „Kosárba teszem" gombokra is magától frissül.
        add_filter('woocommerce_add_to_cart_fragments', array($this, 'cart_fragments'));

        add_action('wc_ajax_and_order_wp_get_cart', array($this, 'ajax_get_cart'));
        add_action('wc_ajax_and_order_wp_set_qty', array($this, 'ajax_set_qty'));
        add_action('wc_ajax_and_order_wp_remove_item', array($this, 'ajax_remove_item'));
    }

    /**
     * Meg kell-e jeleníteni a lebegő kosarat az aktuális kérésben.
     */
    public function is_active(): bool
    {
        if (!And_Order_WP_Settings::is_enabled('fc_enabled') || !function_exists('WC')) {
            return false;
        }

        // Az AJAX kérések technikailag admin kontextusban is futhatnak, de a
        // fragmenteket ilyenkor is ki kell szolgálnunk.
        if (is_admin() && !wp_doing_ajax() && !(defined('WC_DOING_AJAX') && WC_DOING_AJAX)) {
            return false;
        }

        /**
         * Szűrő a lebegő kosár elrejtéséhez bizonyos oldalakon.
         *
         * @param bool $active Aktív-e a lebegő kosár.
         */
        return (bool) apply_filters('and_order_wp_floating_cart_active', true);
    }

    /**
     * A panel melyik oldalról csússzon be a beállított sarok alapján.
     */
    public static function side_from_position(string $position): string
    {
        return false !== strpos($position, 'left') ? 'left' : 'right';
    }

    /* ---------------------------------------------------------------------
     * Eszközök
     * ------------------------------------------------------------------ */

    public function enqueue_assets(): void
    {
        if (!$this->is_active()) {
            return;
        }

        wp_enqueue_style('and-order-wp-floating-cart', AND_ORDER_WP_URL . 'assets/css/floating-cart.css', array(), AND_ORDER_WP_VERSION);
        wp_enqueue_script('and-order-wp-floating-cart', AND_ORDER_WP_URL . 'assets/js/floating-cart.js', array('jquery'), AND_ORDER_WP_VERSION, true);

        wp_localize_script(
            'and-order-wp-floating-cart',
            'andOrderFloatingCart',
            array(
                'endpoints' => array(
                    'getCart'    => $this->endpoint('and_order_wp_get_cart'),
                    'setQty'     => $this->endpoint('and_order_wp_set_qty'),
                    'removeItem' => $this->endpoint('and_order_wp_remove_item'),
                    'addToCart'  => $this->endpoint('and_order_wp_add_to_cart'),
                ),
                'nonce'     => wp_create_nonce(self::NONCE_ACTION),
                'nativeAjax' => And_Order_WP_Settings::is_enabled('ajax_add_to_cart'),
                'i18n'      => array(
                    'open'    => __('Kosár megnyitása', 'and-order-wp'),
                    'close'   => __('Kosár bezárása', 'and-order-wp'),
                    'error'   => __('A művelet nem sikerült. Kérjük, próbáld újra.', 'and-order-wp'),
                ),
            )
        );
    }

    /**
     * WooCommerce AJAX végpont URL-je.
     */
    private function endpoint(string $action): string
    {
        if (class_exists('WC_AJAX')) {
            return WC_AJAX::get_endpoint($action);
        }

        return add_query_arg('wc-ajax', $action, home_url('/'));
    }

    /* ---------------------------------------------------------------------
     * Ikonok
     * ------------------------------------------------------------------ */

    /**
     * A választható ikonok SVG jelölése. `currentColor`-t használ, így az
     * ikonszín sima CSS `color` értékkel állítható.
     *
     * @param string $icon Ikon kulcsa.
     */
    public static function icon_svg(string $icon): string
    {
        $paths = array(
            'cart'    => '<circle cx="9" cy="20" r="1.6"/><circle cx="18.5" cy="20" r="1.6"/><path d="M2 3h3l2.4 11.3a1.8 1.8 0 0 0 1.8 1.4h8.6a1.8 1.8 0 0 0 1.8-1.4L21.5 7H6"/>',
            'bag'     => '<path d="M6.2 2.5 3.5 6.2V20a1.8 1.8 0 0 0 1.8 1.8h13.4A1.8 1.8 0 0 0 20.5 20V6.2l-2.7-3.7z"/><path d="M3.5 6.2h17"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'trolley' => '<path d="M2 3h2.3l.7 2.6"/><path d="M5 5.6 21.5 8.4l-1.7 6.9-12.9-1.5z"/><path d="M7.6 14 8.9 18.3h9.9"/><circle cx="10.6" cy="20.6" r="1.5"/><circle cx="18.4" cy="20.6" r="1.5"/>',
        );

        $key = isset($paths[$icon]) ? $icon : 'cart';

        return '<svg class="and-fc-svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$key] . '</svg>';
    }

    /* ---------------------------------------------------------------------
     * Megjelenítés
     * ------------------------------------------------------------------ */

    public function render(): void
    {
        if (!$this->is_active() || !WC()->cart) {
            return;
        }

        $settings = And_Order_WP_Settings::all();
        $position = $settings['fc_position'];
        $side     = self::side_from_position($position);
        ?>
        <div
            class="and-fc and-fc--<?php echo esc_attr($side); ?>"
            data-position="<?php echo esc_attr($position); ?>"
            data-side="<?php echo esc_attr($side); ?>"
            style="--and-fc-button:<?php echo esc_attr($settings['fc_button_color']); ?>;--and-fc-icon:<?php echo esc_attr($settings['fc_icon_color']); ?>"
        >
            <button
                type="button"
                class="and-fc-toggle and-fc-toggle--<?php echo esc_attr($settings['fc_shape']); ?>"
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="and-fc-panel"
            >
                <span class="and-fc-toggle-icon"><?php echo self::icon_svg($settings['fc_icon']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fix, beégetett SVG jelölés. ?></span>
                <?php echo $this->badge_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saját, escape-elt jelölés. ?>
                <span class="and-fc-sr"><?php esc_html_e('Kosár megnyitása', 'and-order-wp'); ?></span>
            </button>

            <div class="and-fc-backdrop" hidden></div>

            <aside
                id="and-fc-panel"
                class="and-fc-panel"
                role="dialog"
                aria-modal="true"
                aria-label="<?php esc_attr_e('Kosár', 'and-order-wp'); ?>"
                hidden
            >
                <header class="and-fc-head">
                    <h2 class="and-fc-heading"><?php esc_html_e('Kosarad', 'and-order-wp'); ?></h2>
                    <button type="button" class="and-fc-close" aria-label="<?php esc_attr_e('Kosár bezárása', 'and-order-wp'); ?>">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                            <path d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </header>

                <?php echo $this->panel_inner_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saját, escape-elt jelölés. ?>
            </aside>
        </div>
        <?php
    }

    /**
     * A tételszám buborék jelölése.
     */
    public function badge_html(): string
    {
        $count = (WC()->cart && And_Order_WP_Settings::is_enabled('fc_show_badge')) ? WC()->cart->get_cart_contents_count() : 0;

        return sprintf(
            '<span class="and-fc-badge%1$s">%2$s</span>',
            $count > 0 ? '' : ' is-empty',
            esc_html((string) $count)
        );
    }

    /**
     * A panel cserélhető belső tartalma - ez a WooCommerce fragment célpontja.
     */
    public function panel_inner_html(): string
    {
        $cart = WC()->cart;

        ob_start();
        ?>
        <div class="and-fc-inner" data-layout="<?php echo esc_attr(And_Order_WP_Settings::get('fc_layout', 'list')); ?>">
            <input type="hidden" class="and-fc-nonce" value="<?php echo esc_attr(wp_create_nonce(self::NONCE_ACTION)); ?>" />

            <?php if (!$cart || $cart->is_empty()) : ?>
                <div class="and-fc-empty">
                    <?php echo self::icon_svg(And_Order_WP_Settings::get('fc_icon', 'cart')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fix SVG. ?>
                    <p><?php esc_html_e('A kosarad még üres.', 'and-order-wp'); ?></p>
                    <button type="button" class="and-fc-btn and-fc-btn--primary and-fc-continue"><?php esc_html_e('Vásárlás folytatása', 'and-order-wp'); ?></button>
                </div>
            <?php else : ?>
                <div class="and-fc-body">
                    <?php $this->render_items($cart); ?>
                </div>

                <div class="and-fc-summary">
                    <div class="and-fc-row">
                        <span><?php esc_html_e('Részösszeg', 'and-order-wp'); ?></span>
                        <span><?php echo wp_kses_post($cart->get_cart_subtotal()); ?></span>
                    </div>

                    <?php if ($cart->get_discount_total() > 0) : ?>
                        <div class="and-fc-row and-fc-row--discount">
                            <span><?php esc_html_e('Kedvezmény', 'and-order-wp'); ?></span>
                            <span>-<?php echo wp_kses_post(wc_price($cart->get_discount_total())); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (wc_tax_enabled()) : ?>
                        <div class="and-fc-row and-fc-row--tax">
                            <span><?php esc_html_e('Adó (ÁFA)', 'and-order-wp'); ?></span>
                            <span><?php echo wp_kses_post(wc_price($cart->get_total_tax())); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="and-fc-row and-fc-row--total">
                        <span><?php esc_html_e('Végösszeg', 'and-order-wp'); ?></span>
                        <span><?php echo wp_kses_post($cart->get_total()); ?></span>
                    </div>
                </div>

                <div class="and-fc-actions">
                    <a class="and-fc-btn and-fc-btn--primary" href="<?php echo esc_url(wc_get_checkout_url()); ?>"><?php esc_html_e('Tovább a pénztárhoz', 'and-order-wp'); ?></a>
                    <a class="and-fc-btn and-fc-btn--ghost" href="<?php echo esc_url(wc_get_cart_url()); ?>"><?php esc_html_e('Kosár megtekintése', 'and-order-wp'); ?></a>
                    <button type="button" class="and-fc-btn and-fc-btn--link and-fc-continue"><?php esc_html_e('Vásárlás folytatása', 'and-order-wp'); ?></button>
                </div>
            <?php endif; ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * Kosártételek kirajzolása a beállított elrendezésben.
     *
     * @param WC_Cart $cart Kosár.
     */
    private function render_items(WC_Cart $cart): void
    {
        $layout = And_Order_WP_Settings::get('fc_layout', 'list');
        $is_grid = 'grid' === $layout;

        printf('<ul class="and-fc-items and-fc-items--%s">', esc_attr($layout));

        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            $product = isset($cart_item['data']) ? $cart_item['data'] : null;

            if (!$product instanceof WC_Product || !$product->exists() || $cart_item['quantity'] <= 0) {
                continue;
            }

            if (!apply_filters('woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key)) {
                continue;
            }

            $name      = apply_filters('woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key);
            $permalink = $product->is_visible() ? $product->get_permalink($cart_item) : '';
            $meta      = wc_get_formatted_cart_item_data($cart_item, true);
            $subtotal  = apply_filters('woocommerce_cart_item_subtotal', $cart->get_product_subtotal($product, $cart_item['quantity']), $cart_item, $cart_item_key);
            ?>
            <li class="and-fc-item" data-key="<?php echo esc_attr($cart_item_key); ?>">
                <?php if ($is_grid) : ?>
                    <div class="and-fc-item-thumb">
                        <?php echo wp_kses_post($product->get_image('woocommerce_thumbnail')); ?>
                    </div>
                <?php endif; ?>

                <div class="and-fc-item-main">
                    <?php if ('' !== $permalink) : ?>
                        <a class="and-fc-item-name" href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($name); ?></a>
                    <?php else : ?>
                        <span class="and-fc-item-name"><?php echo esc_html($name); ?></span>
                    <?php endif; ?>

                    <?php if ('' !== $meta) : ?>
                        <div class="and-fc-item-meta"><?php echo wp_kses_post($meta); ?></div>
                    <?php endif; ?>

                    <div class="and-fc-item-controls">
                        <div class="and-fc-qty" role="group" aria-label="<?php esc_attr_e('Mennyiség', 'and-order-wp'); ?>">
                            <button type="button" class="and-fc-qty-btn" data-step="-1" aria-label="<?php esc_attr_e('Mennyiség csökkentése', 'and-order-wp'); ?>">&minus;</button>
                            <span class="and-fc-qty-value"><?php echo esc_html((string) $cart_item['quantity']); ?></span>
                            <button type="button" class="and-fc-qty-btn" data-step="1" aria-label="<?php esc_attr_e('Mennyiség növelése', 'and-order-wp'); ?>">&plus;</button>
                        </div>

                        <span class="and-fc-item-price"><?php echo wp_kses_post($subtotal); ?></span>

                        <button type="button" class="and-fc-remove" aria-label="<?php esc_attr_e('Tétel eltávolítása', 'and-order-wp'); ?>">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                                <path d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </li>
            <?php
        }

        echo '</ul>';
    }

    /* ---------------------------------------------------------------------
     * Fragmentek és AJAX
     * ------------------------------------------------------------------ */

    /**
     * A panel és a buborék hozzáadása a WooCommerce fragmentekhez.
     *
     * @param array<string,string> $fragments Meglévő fragmentek.
     *
     * @return array<string,string>
     */
    public function cart_fragments($fragments): array
    {
        $fragments = is_array($fragments) ? $fragments : array();

        if (!$this->is_active() || !WC()->cart) {
            return $fragments;
        }

        $fragments['div.and-fc-inner']   = $this->panel_inner_html();
        $fragments['span.and-fc-badge'] = $this->badge_html();

        return $fragments;
    }

    /**
     * Friss fragmentek visszaadása.
     */
    private function send_fragments(): void
    {
        WC()->cart->calculate_totals();

        wp_send_json(
            array(
                'error'     => false,
                'fragments' => apply_filters('woocommerce_add_to_cart_fragments', array()),
                'cart_hash' => WC()->cart->get_cart_hash(),
                'nonce'     => wp_create_nonce(self::NONCE_ACTION),
            )
        );
    }

    /**
     * Csak olvasás - nonce nélkül is kiszolgálható, mert kizárólag a kérést
     * küldő saját munkamenetének kosarát adja vissza. A válaszban friss nonce-t
     * küldünk, így a teljes oldalas gyorsítótárból érkező elavult nonce is
     * javítható egy újrapróbálkozással.
     */
    public function ajax_get_cart(): void
    {
        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json(array('error' => true, 'message' => __('A kosár nem érhető el.', 'and-order-wp')));
        }

        $this->send_fragments();
    }

    public function ajax_set_qty(): void
    {
        $this->verify_write_request();

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- A nonce ellenőrzése a `verify_write_request()`-ben megtörtént.
        $key      = isset($_POST['cart_item_key']) ? wc_clean(wp_unslash($_POST['cart_item_key'])) : '';
        $quantity = isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : 0;
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        $key = is_string($key) ? $key : '';

        if ('' === $key || !WC()->cart->get_cart_item($key)) {
            wp_send_json(array('error' => true, 'message' => __('A kosártétel nem található.', 'and-order-wp')));
        }

        if ($quantity <= 0) {
            WC()->cart->remove_cart_item($key);
        } else {
            WC()->cart->set_quantity($key, $quantity, false);
        }

        $this->send_fragments();
    }

    public function ajax_remove_item(): void
    {
        $this->verify_write_request();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- A nonce ellenőrzése a `verify_write_request()`-ben megtörtént.
        $key = isset($_POST['cart_item_key']) ? wc_clean(wp_unslash($_POST['cart_item_key'])) : '';
        $key = is_string($key) ? $key : '';

        if ('' === $key || !WC()->cart->get_cart_item($key)) {
            wp_send_json(array('error' => true, 'message' => __('A kosártétel nem található.', 'and-order-wp')));
        }

        WC()->cart->remove_cart_item($key);

        $this->send_fragments();
    }

    /**
     * Írási művelet ellenőrzése. Hibás nonce esetén külön hibakódot küldünk,
     * hogy a kliens friss nonce-szal újrapróbálkozhasson.
     */
    private function verify_write_request(): void
    {
        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json(array('error' => true, 'message' => __('A kosár nem érhető el.', 'and-order-wp')));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Épp ez a nonce ellenőrzése.
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json(
                array(
                    'error'   => true,
                    'code'    => 'invalid_nonce',
                    'nonce'   => wp_create_nonce(self::NONCE_ACTION),
                    'message' => __('Lejárt a munkamenet. Kérjük, próbáld újra.', 'and-order-wp'),
                )
            );
        }
    }
}
