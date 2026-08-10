<?php
/**
 * WooCommerce blokkok kijavítása.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Blocks
{
    public function __construct()
    {
        // Az „Üres kosár” blokk a szülő Kosár blokkon belül renderelődik, ezért
        // mindkettőre felkötjük magunkat. A művelet idempotens: a második
        // lefutáskor már nincs mit átírni.
        add_filter('render_block_woocommerce/empty-cart-block', array($this, 'fix_shop_links'), 20);
        add_filter('render_block_woocommerce/cart', array($this, 'fix_shop_links'), 20);
    }

    /**
     * Az „Üres kosár” blokk „Browse store” gombjának javítása.
     *
     * A WooCommerce a Kosár oldal (illetve blokk témáknál a `cart.html` sablon)
     * tartalmát a bolt akkori URL-jével generálja, és a hivatkozást beégeti a
     * mentett jelölésbe. Ha később megváltozik a boltoldal állandó hivatkozása
     * - például `/shop`-ról `/uzlet/`-re -, a gomb a régi, immár nem létező
     * útvonalra mutat, mert nincs benne semmilyen futásidejű feloldás.
     *
     * Itt csak azokat a hivatkozásokat írjuk át, amelyek a beégetett,
     * alapértelmezett bolt-útvonalra mutatnak, és csak akkor, ha a valódi
     * boltoldal ettől eltér. Minden más hivatkozáshoz nem nyúlunk.
     *
     * @param string $block_content A blokk kirenderelt jelölése.
     *
     * @return string
     */
    public function fix_shop_links($block_content): string
    {
        $block_content = (string) $block_content;

        if (is_admin() || !And_Order_WP_Settings::is_enabled('fix_empty_cart_link')) {
            return $block_content;
        }

        if (false === stripos($block_content, '<a ')) {
            return $block_content;
        }

        $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '';

        if (!is_string($shop_url) || '' === $shop_url) {
            return $block_content;
        }

        $shop_path = $this->normalize_path($shop_url);

        if ('' === $shop_path) {
            return $block_content;
        }

        /**
         * Azok az útvonalak, amelyeket elavult boltlinknek tekintünk.
         *
         * @param array<int,string> $paths     Elavult útvonalak.
         * @param string            $shop_path A boltoldal aktuális útvonala.
         */
        $stale = apply_filters('and_order_wp_stale_shop_paths', array('shop'), $shop_path);

        $stale = array_filter(
            array_map(array($this, 'normalize_path'), (array) $stale),
            function ($path) use ($shop_path) {
                return '' !== $path && $path !== $shop_path;
            }
        );

        if (!$stale) {
            return $block_content;
        }

        $result = preg_replace_callback(
            '/(<a\b[^>]*?\shref=)(["\'])(.*?)\2/i',
            function (array $matches) use ($stale, $shop_url) {
                $path = $this->normalize_path(html_entity_decode($matches[3], ENT_QUOTES, 'UTF-8'));

                if (!in_array($path, $stale, true)) {
                    return $matches[0];
                }

                return $matches[1] . $matches[2] . esc_url($shop_url) . $matches[2];
            },
            $block_content
        );

        return null === $result ? $block_content : $result;
    }

    /**
     * Egy hivatkozásból a webhelyen belüli, előtag nélküli útvonal.
     *
     * Idegen hosztra mutató hivatkozásokra üres stringet ad vissza, így azokat
     * sosem írjuk át.
     *
     * @param string $url Hivatkozás vagy útvonal.
     *
     * @return string
     */
    private function normalize_path(string $url): string
    {
        $url = trim($url);

        if ('' === $url) {
            return '';
        }

        $parts = wp_parse_url($url);

        if (false === $parts) {
            return '';
        }

        if (isset($parts['host'])) {
            $home_host = wp_parse_url(home_url(), PHP_URL_HOST);

            if (!is_string($home_host) || strtolower($parts['host']) !== strtolower($home_host)) {
                return '';
            }
        }

        $path = isset($parts['path']) ? $parts['path'] : '';

        // Alkönyvtáras WordPress telepítés előtagjának levágása.
        $base = wp_parse_url(home_url('/'), PHP_URL_PATH);

        if (is_string($base) && '/' !== $base && '' !== $base && 0 === strpos($path, $base)) {
            $path = substr($path, strlen($base));
        }

        return trim($path, '/');
    }
}
