<?php
/**
 * Konyhai rendelésösszegző - HPOS-kompatibilis módon.
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class And_Order_WP_Orders
{
    public function __construct()
    {
        add_action('add_meta_boxes', array($this, 'register_meta_box'));
        add_action('woocommerce_admin_order_data_after_order_details', array($this, 'render_inline_summary'));
    }

    /**
     * A meta box regisztrálása.
     *
     * HPOS mellett a képernyő azonosítója `woocommerce_page_wc-orders`,
     * klasszikus tárolásnál `shop_order` - ezért kérdezzük le futásidőben.
     */
    public function register_meta_box(): void
    {
        add_meta_box(
            'and-order-wp-kitchen',
            __('And Order WP - Konyhai összegzés', 'and-order-wp'),
            array($this, 'render_meta_box'),
            And_Order_WP::order_screen_id(),
            'side',
            'high'
        );
    }

    /**
     * A meta box tartalma.
     *
     * HPOS mellett a callback `WC_Order` példányt kap, klasszikus tárolásnál
     * `WP_Post`-ot - mindkettőt kezeljük.
     *
     * @param WP_Post|WC_Order $post_or_order Az aktuális rendelés vagy bejegyzés.
     */
    public function render_meta_box($post_or_order): void
    {
        $order = $this->resolve_order($post_or_order);

        if (!$order) {
            return;
        }

        $note = $order->get_customer_note();
        ?>
        <div class="and-order-kitchen-box">
            <p>
                <strong><?php esc_html_e('Állapot:', 'and-order-wp'); ?></strong>
                <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
            </p>
            <p>
                <strong><?php esc_html_e('Fizetés:', 'and-order-wp'); ?></strong>
                <?php echo esc_html($order->get_payment_method_title() ?: __('Nincs megadva', 'and-order-wp')); ?>
            </p>
            <p>
                <strong><?php esc_html_e('Megjegyzés:', 'and-order-wp'); ?></strong>
                <?php echo esc_html('' !== $note ? $note : __('Nincs', 'and-order-wp')); ?>
            </p>

            <?php $prep = $this->longest_prep_time($order); ?>
            <?php if ($prep > 0) : ?>
                <p>
                    <strong><?php esc_html_e('Becsült elkészítés:', 'and-order-wp'); ?></strong>
                    <?php
                    /* translators: %d: percben megadott elkészítési idő */
                    echo esc_html(sprintf(__('kb. %d perc', 'and-order-wp'), $prep));
                    ?>
                </p>
            <?php endif; ?>

            <ul>
                <?php foreach ($order->get_items() as $item) : ?>
                    <li>
                        <?php echo esc_html($item->get_quantity() . ' × ' . $item->get_name()); ?>
                        <?php
                        $allergens = $item->get_meta(And_Order_WP_Product_Data::META_ALLERGENS);
                        if ($allergens) :
                            ?>
                            <em class="and-order-allergens"><?php echo esc_html($allergens); ?></em>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }

    /**
     * Rövid összegző a rendelés adatai alatt.
     *
     * @param WC_Order $order Rendelés.
     */
    public function render_inline_summary($order): void
    {
        if (!$order instanceof WC_Order) {
            return;
        }

        $note = $order->get_customer_note();

        printf(
            '<div class="and-order-inline-summary"><h3>%1$s</h3><p>%2$s %3$s</p></div>',
            esc_html__('And Order WP konyhai infó', 'and-order-wp'),
            esc_html__('Rendelési megjegyzés:', 'and-order-wp'),
            esc_html('' !== $note ? $note : __('Nincs megjegyzés', 'and-order-wp'))
        );
    }

    /**
     * A rendelés leghosszabb elkészítési ideje percben.
     *
     * @param WC_Order $order Rendelés.
     */
    private function longest_prep_time(WC_Order $order): int
    {
        $longest = 0;

        foreach ($order->get_items() as $item) {
            $minutes = (int) $item->get_meta(And_Order_WP_Product_Data::META_PREP_TIME);

            if ($minutes > $longest) {
                $longest = $minutes;
            }
        }

        return $longest;
    }

    /**
     * `WP_Post` vagy `WC_Order` bemenetből rendelés objektum.
     *
     * @param WP_Post|WC_Order|mixed $post_or_order Bemenet.
     *
     * @return WC_Order|null
     */
    private function resolve_order($post_or_order): ?WC_Order
    {
        if ($post_or_order instanceof WC_Order) {
            return $post_or_order;
        }

        if ($post_or_order instanceof WP_Post) {
            $order = wc_get_order($post_or_order->ID);

            return $order instanceof WC_Order ? $order : null;
        }

        return null;
    }
}
