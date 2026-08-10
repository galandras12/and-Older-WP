<?php
/**
 * Plugin Name: And Order WP
 * Plugin URI: https://github.com/galandras12/and-Older-WP
 * Description: Modern WooCommerce alapú éttermi rendeléskezelő menükhöz, kategóriákhoz, képekhez, variációkhoz, rendelési összetevőkhöz és lebegő kosárhoz.
 * Version: 1.2.0
 * Author: AndrasG + AI
 * Text Domain: and-order-wp
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.6
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package AndOrderWP
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AND_ORDER_WP_VERSION', '1.2.0');
define('AND_ORDER_WP_FILE', __FILE__);
define('AND_ORDER_WP_PATH', plugin_dir_path(__FILE__));
define('AND_ORDER_WP_URL', plugin_dir_url(__FILE__));

require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-settings.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-install.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-admin.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-product-data.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-orders.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-ajax-cart.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-blocks.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp-floating-cart.php';
require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp.php';

/**
 * Fő plugin példány.
 *
 * @return And_Order_WP
 */
function and_order_wp(): And_Order_WP
{
    return And_Order_WP::instance();
}

/*
 * A `before_woocommerce_init` a `plugins_loaded` -1 prioritásán tüzel, ezért a
 * HPOS deklarációt a plugin betöltésekor kell regisztrálni, nem a `plugins_loaded`
 * 10-es prioritásán felépülő példányból - különben a hook menthetetlenül elkésne.
 */
add_action(
    'before_woocommerce_init',
    static function () {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', AND_ORDER_WP_FILE, true);
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', AND_ORDER_WP_FILE, true);
        }
    }
);

add_action('plugins_loaded', 'and_order_wp');

register_activation_hook(__FILE__, array('And_Order_WP_Install', 'activate'));
register_deactivation_hook(__FILE__, array('And_Order_WP_Install', 'deactivate'));
