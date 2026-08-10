<?php
/**
 * Beállítások tárolása, alapértelmezései és tisztítása.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Settings
{
    public const OPTION = 'and_order_wp_settings';

    /**
     * Futásidejű gyorsítótár, hogy egy kérésben ne olvassunk feleslegesen.
     *
     * @var array<string,string>|null
     */
    private static $cache = null;

    /**
     * Alapértelmezett értékek.
     *
     * @return array<string,string>
     */
    public static function defaults(): array
    {
        return array(
            // Általános.
            'ajax_add_to_cart'   => 'yes',
            'block_add_to_cart'  => 'yes',
            'fix_empty_cart_link' => 'yes',
            'force_cart_fragments' => 'yes',
            'show_product_meta'  => 'yes',

            // Lebegő kosár.
            'fc_enabled'         => 'yes',
            'fc_shape'           => 'round',
            'fc_icon'            => 'cart',
            'fc_button_color'    => '#ea580c',
            'fc_icon_color'      => '#ffffff',
            'fc_position'        => 'bottom-right',
            'fc_layout'          => 'list',
            'fc_show_badge'      => 'yes',
        );
    }

    /**
     * Az egyes mezők megengedett értékei. A hex színek nem szerepelnek itt,
     * azokat a `sanitize_hex_color()` kezeli.
     *
     * @return array<string,array<int,string>>
     */
    public static function choices(): array
    {
        return array(
            'ajax_add_to_cart'     => array('yes', 'no'),
            'block_add_to_cart'    => array('yes', 'no'),
            'fix_empty_cart_link'  => array('yes', 'no'),
            'force_cart_fragments' => array('yes', 'no'),
            'show_product_meta'    => array('yes', 'no'),
            'fc_enabled'           => array('yes', 'no'),
            'fc_shape'             => array('round', 'square'),
            'fc_icon'              => array('cart', 'bag', 'trolley'),
            'fc_position'          => array('top-right', 'bottom-right', 'top-left', 'bottom-left'),
            'fc_layout'            => array('list', 'grid'),
            'fc_show_badge'        => array('yes', 'no'),
        );
    }

    /**
     * Teljes, alapértelmezésekkel kiegészített beállításhalmaz.
     *
     * @return array<string,string>
     */
    public static function all(): array
    {
        if (null === self::$cache) {
            $stored = get_option(self::OPTION, array());
            if (!is_array($stored)) {
                $stored = array();
            }

            self::$cache = self::sanitize(array_merge(self::defaults(), $stored));
        }

        return self::$cache;
    }

    /**
     * Egy beállítás értéke.
     *
     * @param string $key     Beállítás kulcsa.
     * @param string $default Visszatérési érték ismeretlen kulcsra.
     *
     * @return string
     */
    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();

        return isset($all[$key]) ? $all[$key] : $default;
    }

    /**
     * Igaz, ha az adott kapcsoló be van kapcsolva.
     *
     * @param string $key Beállítás kulcsa.
     *
     * @return bool
     */
    public static function is_enabled(string $key): bool
    {
        return 'yes' === self::get($key, 'no');
    }

    /**
     * A futásidejű gyorsítótár ürítése (mentés után hívjuk).
     */
    public static function flush_cache(): void
    {
        self::$cache = null;
    }

    /**
     * Beérkező értékek tisztítása. Ismeretlen kulcsokat eldobunk, az érvénytelen
     * értékeket az alapértelmezettre esszük vissza.
     *
     * @param mixed $input Nyers bemenet.
     *
     * @return array<string,string>
     */
    public static function sanitize($input): array
    {
        $defaults = self::defaults();
        $choices  = self::choices();
        $clean    = array();

        if (!is_array($input)) {
            $input = array();
        }

        foreach ($defaults as $key => $default) {
            $value = isset($input[$key]) ? $input[$key] : null;

            if (isset($choices[$key])) {
                $value          = is_scalar($value) ? sanitize_key((string) $value) : '';
                $clean[$key] = in_array($value, $choices[$key], true) ? $value : $default;
                continue;
            }

            // A maradék két mező színérték.
            $hex         = is_scalar($value) ? self::sanitize_hex((string) $value) : '';
            $clean[$key] = '' !== $hex ? $hex : $default;
        }

        return $clean;
    }

    /**
     * Hex szín tisztítása.
     *
     * A core `sanitize_hex_color()` a customizer fájljában él, ezért a frontenden
     * nem mindig elérhető - saját, azonos szemantikájú ellenőrzést használunk.
     *
     * @param string $color Nyers színérték.
     *
     * @return string Érvényes `#rgb` / `#rrggbb`, vagy üres string.
     */
    public static function sanitize_hex(string $color): string
    {
        $color = trim($color);

        return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color) ? strtolower($color) : '';
    }
}
