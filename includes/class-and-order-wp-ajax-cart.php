<?php
/**
 * Az áruházi terméklistákon működő AJAX „Kosárba teszem" helyreállítása.
 *
 * A leggyakoribb hibaokok:
 *  - a `wc-add-to-cart` / `wc-cart-fragments` szkriptet a sablon vagy egy
 *    optimalizáló bővítmény nem tölti be,
 *  - a sablon felülírja a hurok gombját, és lemarad az `ajax_add_to_cart` osztály,
 *  - a WooCommerce beállításban ki van kapcsolva az AJAX kosárba tétel.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Ajax_Cart
{
    public function __construct()
    {
        add_action('wp_enqueue_scripts', array($this, 'ensure_cart_scripts'), 20);
        add_filter('woocommerce_loop_add_to_cart_args', array($this, 'ensure_ajax_class_args'), 20, 2);
        add_filter('woocommerce_loop_add_to_cart_link', array($this, 'ensure_ajax_class_markup'), 20, 3);

        // A blokk alapú „Termék gomb” átállítása a klasszikus AJAX útvonalra.
        add_filter('render_block_woocommerce/product-button', array($this, 'convert_block_product_button'), 20);

        // Saját, mindig elérhető végpont a natív szkript tartalék megoldásaként.
        add_action('wc_ajax_and_order_wp_add_to_cart', array($this, 'ajax_add_to_cart'));
    }

    private function enabled(): bool
    {
        return And_Order_WP_Settings::is_enabled('ajax_add_to_cart');
    }

    /**
     * A WooCommerce ezeket a szkripteket csak akkor tölti be, ha az
     * „AJAX kosárba tétel" opció be van kapcsolva. A szkriptek regisztrálása
     * viszont mindig megtörténik, ezért itt biztonságosan sorba állíthatjuk
     * őket - a WooCommerce lokalizálója a `wp_print_footer_scripts` hookon
     * ezek után is megtalálja és felparaméterezi őket.
     */
    public function ensure_cart_scripts(): void
    {
        if (is_admin()) {
            return;
        }

        if ($this->enabled() && wp_script_is('wc-add-to-cart', 'registered')) {
            wp_enqueue_script('wc-add-to-cart');
        }

        if (And_Order_WP_Settings::is_enabled('force_cart_fragments') && wp_script_is('wc-cart-fragments', 'registered')) {
            wp_enqueue_script('wc-cart-fragments');
        }
    }

    /**
     * A hurokgomb argumentumainak kiegészítése az AJAX osztállyal.
     *
     * @param array<string,mixed> $args    Gomb argumentumok.
     * @param WC_Product|mixed    $product Termék.
     *
     * @return array<string,mixed>
     */
    public function ensure_ajax_class_args($args, $product): array
    {
        $args = is_array($args) ? $args : array();

        if (!$this->enabled() || !$this->supports_ajax($product)) {
            return $args;
        }

        $classes = isset($args['class']) ? explode(' ', (string) $args['class']) : array();

        foreach (array('add_to_cart_button', 'ajax_add_to_cart') as $required) {
            if (!in_array($required, $classes, true)) {
                $classes[] = $required;
            }
        }

        $args['class'] = implode(' ', array_filter(array_unique($classes)));

        if (!isset($args['attributes']) || !is_array($args['attributes'])) {
            $args['attributes'] = array();
        }

        $args['attributes']['data-product_id']  = $product->get_id();
        $args['attributes']['data-product_sku'] = $product->get_sku();

        if (!isset($args['attributes']['data-quantity'])) {
            $args['attributes']['data-quantity'] = isset($args['quantity']) ? $args['quantity'] : 1;
        }

        return $args;
    }

    /**
     * Ha a sablon saját jelölést ad vissza, az `ajax_add_to_cart` osztályt és a
     * termékazonosítót a kész HTML nyitó `<a>` tagjébe pótoljuk.
     *
     * @param string           $html    A gomb jelölése.
     * @param WC_Product|mixed $product Termék.
     * @param array            $args    Gomb argumentumok.
     *
     * @return string
     */
    public function ensure_ajax_class_markup($html, $product, $args = array()): string
    {
        $html = (string) $html;

        if (!$this->enabled() || !$this->supports_ajax($product)) {
            return $html;
        }

        if (false !== strpos($html, 'ajax_add_to_cart')) {
            return $html;
        }

        $product_id = (int) $product->get_id();
        $quantity   = isset($args['quantity']) ? (string) $args['quantity'] : '1';

        // Csak az első nyitó horgonyt módosítjuk, a tartalmát érintetlenül hagyjuk.
        $patched = preg_replace_callback(
            '/<a\b[^>]*>/i',
            static function (array $matches) use ($product_id, $quantity) {
                $tag = $matches[0];

                if (preg_match('/\sclass\s*=\s*(["\'])(.*?)\1/i', $tag, $class_match)) {
                    $tag = str_replace(
                        $class_match[0],
                        ' class="' . $class_match[2] . ' add_to_cart_button ajax_add_to_cart"',
                        $tag
                    );
                } else {
                    $tag = preg_replace('/^<a\b/i', '<a class="add_to_cart_button ajax_add_to_cart"', $tag);
                }

                if (false === strpos($tag, 'data-product_id')) {
                    $tag = preg_replace(
                        '/\s*\/?>$/',
                        ' data-product_id="' . $product_id . '" data-quantity="' . esc_attr($quantity) . '">',
                        $tag
                    );
                }

                return $tag;
            },
            $html,
            1
        );

        return null === $patched ? $html : $patched;
    }

    /**
     * A WooCommerce „Termék gomb” blokk átállítása a klasszikus AJAX útvonalra.
     *
     * A blokk (Termékgyűjtemény, Minden termék) nem a `wc-add-to-cart` szkriptet
     * használja, hanem az Interactivity API-t (`data-wp-interactive`,
     * `data-wp-on--click="actions.addCartItem"`) és a Store API-t. A klasszikus
     * szkript szándékosan ki is hagyja ezeket a gombokat
     * (`.add_to_cart_button:not(.wc-interactive)`), ezért ha az Interactivity
     * modulok nem töltődnek be - mert egy gyorsítótárazó vagy optimalizáló
     * bővítmény összefűzi, késlelteti vagy kihagyja a `type="module"`
     * szkripteket -, a gomb kattintásra egyszerűen nem csinál semmit.
     *
     * A megoldás: eltávolítjuk a blokk Interactivity jelöléseit, így a gomb sima
     * klasszikus AJAX gombbá válik. Az `add_to_cart_button`, `ajax_add_to_cart`,
     * `data-product_id` és `data-quantity` már eleve rajta van, tehát a
     * `wc-add-to-cart` szkript ettől kezdve kezeli - a kosárfragmentekkel
     * együtt, amiktől a lebegő kosár is frissül.
     *
     * @param string $block_content A blokk kirenderelt jelölése.
     *
     * @return string
     */
    public function convert_block_product_button($block_content): string
    {
        $block_content = (string) $block_content;

        if (is_admin() || !And_Order_WP_Settings::is_enabled('block_add_to_cart')) {
            return $block_content;
        }

        // Csak akkor nyúlunk hozzá, ha tényleg az interaktív változatról van szó.
        if (false === strpos($block_content, 'wc-interactive')) {
            return $block_content;
        }

        // 0. A gomb feliratának kimentése, MIELŐTT az attribútumokat eltávolítjuk.
        //    A szerver által küldött jelölésben a feliratot tartalmazó span üres:
        //    a szöveget a `data-wp-text="state.addToCartText"` írja be a böngészőben.
        //    Ha ezt elvennénk pótlás nélkül, felirat nélküli gomb maradna.
        $label = $this->extract_block_button_label($block_content);

        // 1. Az összes Interactivity API attribútum eltávolítása. A `data-wp-context`
        //    értéke HTML-escape-elt JSON, ezért nem tartalmaz nyers idézőjelet.
        $content = preg_replace('/\s+data-wp-[a-zA-Z0-9_.:-]*(?:=(?:"[^"]*"|\'[^\']*\'))?/', '', $block_content);

        if (null === $content) {
            return $block_content;
        }

        // 1/b. A felirat pótlása, ha a gomb szöveg nélkül maradt.
        $content = $this->ensure_block_button_label($content, $label);

        // 2. A `wc-interactive` osztály eltávolítása, hogy a klasszikus szkript
        //    `:not(.wc-interactive)` szűrője már ne zárja ki a gombot.
        $stripped = preg_replace_callback(
            '/\sclass="([^"]*)"/',
            static function (array $matches): string {
                $classes = array_filter(
                    preg_split('/\s+/', trim($matches[1])) ?: array(),
                    static function ($class) {
                        return '' !== $class && 'wc-interactive' !== $class;
                    }
                );

                return ' class="' . implode(' ', $classes) . '"';
            },
            $content
        );

        if (null !== $stripped) {
            $content = $stripped;
        }

        // 3. A blokk saját, tartósan rejtett „Kosár” linkje az Interactivity
        //    nélkül soha nem jelenne meg. Kivesszük, így a WooCommerce a sikeres
        //    kosárba tétel után a saját, működő linkjét teszi a gomb mögé.
        $without_link = preg_replace(
            '#<span\b[^>]*>\s*<a\b[^>]*\bclass="[^"]*\badded_to_cart\b[^"]*"[^>]*>.*?</a>\s*</span>#is',
            '',
            $content
        );

        return null === $without_link ? $content : $without_link;
    }

    /**
     * A blokk gombjának felirata.
     *
     * Elsődlegesen a `data-wp-context` JSON `addToCartText` mezőjéből olvassuk -
     * ez pontosan az a - már lefordított - szöveg, amit a blokk is kiírna.
     * Ha nincs meg, a termék saját feliratára, végül egy általános szövegre esünk vissza.
     *
     * @param string $block_content A blokk eredeti jelölése.
     *
     * @return string Nyers (nem escape-elt) felirat.
     */
    private function extract_block_button_label(string $block_content): string
    {
        if (preg_match('/\sdata-wp-context=(["\'])(.*?)\1/i', $block_content, $matches)) {
            $context = json_decode(html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8'), true);

            if (is_array($context) && isset($context['addToCartText']) && is_string($context['addToCartText']) && '' !== trim($context['addToCartText'])) {
                return $context['addToCartText'];
            }
        }

        if (preg_match('/\sdata-product_id=(["\'])(\d+)\1/i', $block_content, $matches)) {
            $product = function_exists('wc_get_product') ? wc_get_product((int) $matches[2]) : null;

            if ($product instanceof WC_Product) {
                $text = $product->add_to_cart_text();

                if (is_string($text) && '' !== trim($text)) {
                    return $text;
                }
            }
        }

        return __('Kosárba teszem', 'and-order-wp');
    }

    /**
     * A gomb feliratának pótlása, ha az Interactivity attribútumok nélkül üresen maradt.
     *
     * Csak akkor nyúlunk hozzá, ha a gombban tényleg nincs szöveg - így ha egy
     * WooCommerce verzió szerveroldalon is kiírja a feliratot, nem duplázzuk meg.
     *
     * @param string $content A már megtisztított jelölés.
     * @param string $label   A beírandó felirat.
     *
     * @return string
     */
    private function ensure_block_button_label(string $content, string $label): string
    {
        $result = preg_replace_callback(
            '#(<button\b[^>]*>)(.*?)(</button>)#is',
            static function (array $matches) use ($label): string {
                $inner = $matches[2];

                // Van már látható szöveg a gombban - nincs teendő.
                if ('' !== trim(wp_strip_all_tags($inner))) {
                    return $matches[0];
                }

                $escaped = esc_html($label);

                if (preg_match('#<span\b[^>]*>\s*</span>#i', $inner)) {
                    // A blokk üres felirat-spanjének kitöltése.
                    $inner = preg_replace_callback(
                        '#(<span\b[^>]*>)\s*(</span>)#i',
                        static function (array $span) use ($escaped): string {
                            return $span[1] . $escaped . $span[2];
                        },
                        $inner,
                        1
                    );
                } elseif ('' === trim($inner)) {
                    $inner = '<span>' . $escaped . '</span>';
                } else {
                    // Van egyéb jelölés (pl. ikon), de nincs szöveg - kiegészítjük.
                    $inner .= '<span>' . $escaped . '</span>';
                }

                return $matches[1] . $inner . $matches[3];
            },
            $content,
            1
        );

        return null === $result ? $content : $result;
    }

    /**
     * Alkalmas-e a termék AJAX-os kosárba tételre.
     *
     * @param WC_Product|mixed $product Termék.
     */
    private function supports_ajax($product): bool
    {
        return $product instanceof WC_Product
            && $product->supports('ajax_add_to_cart')
            && $product->is_purchasable()
            && $product->is_in_stock();
    }

    /**
     * Tartalék kosárba tétel végpont.
     *
     * A `wc-ajax` végpont a `template_redirect` hookon fut, ekkor a WooCommerce
     * munkamenet és kosár már betöltött - ezért megbízhatóbb, mint egy saját
     * `admin-ajax.php` kezelő.
     */
    public function ajax_add_to_cart(): void
    {
        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json(array('error' => true, 'message' => __('A kosár nem érhető el.', 'and-order-wp')));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- A WooCommerce natív végpontja sem használ nonce-t: a művelet kizárólag a kérést küldő saját munkamenetét érinti.
        $product_id   = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
        $variation_id = isset($_POST['variation_id']) ? absint(wp_unslash($_POST['variation_id'])) : 0;
        $quantity     = isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : 1;
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        $product_id = apply_filters('woocommerce_add_to_cart_product_id', $product_id);
        $product    = $product_id ? wc_get_product($product_id) : null;

        if (!$product instanceof WC_Product) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __('A termék nem található.', 'and-order-wp'),
                )
            );
        }

        $quantity  = $quantity > 0 ? $quantity : 1;
        $passed    = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id);
        $cart_item = false;

        if ($passed) {
            $cart_item = WC()->cart->add_to_cart($product_id, $quantity, $variation_id);
        }

        if (!$cart_item) {
            $notices = function_exists('wc_get_notices') ? wc_get_notices('error') : array();
            $message = '';

            if (!empty($notices)) {
                $first   = reset($notices);
                $message = is_array($first) && isset($first['notice']) ? wp_strip_all_tags($first['notice']) : wp_strip_all_tags((string) $first);
                wc_clear_notices();
            }

            wp_send_json(
                array(
                    'error'       => true,
                    'message'     => '' !== $message ? $message : __('A terméket nem sikerült a kosárba tenni.', 'and-order-wp'),
                    'product_url' => $product->get_permalink(),
                )
            );
        }

        do_action('woocommerce_ajax_added_to_cart', $product_id);

        if ('yes' === get_option('woocommerce_cart_redirect_after_add')) {
            wc_add_to_cart_message(array($product_id => $quantity), true);
        }

        wp_send_json(
            array(
                'error'     => false,
                'fragments' => apply_filters('woocommerce_add_to_cart_fragments', array()),
                'cart_hash' => WC()->cart->get_cart_hash(),
            )
        );
    }
}
