<?php
/**
 * Plugin Name: And Order WP
 * Plugin URI: https://github.com/galandras12/and-Older-WP
 * Description: Modern WooCommerce alapú éttermi rendeléskezelő menükhöz, kategóriákhoz, képekhez, variációkhoz és rendelési összetevőkhöz.
 * Version: 1.0.0
 * Author: AndrasG + AI
 * Text Domain: and-order-wp
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.0
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AND_ORDER_WP_VERSION', '1.0.0');
define('AND_ORDER_WP_FILE', __FILE__);
define('AND_ORDER_WP_PATH', plugin_dir_path(__FILE__));
define('AND_ORDER_WP_URL', plugin_dir_url(__FILE__));

require_once AND_ORDER_WP_PATH . 'includes/class-and-order-wp.php';

function and_order_wp(): And_Order_WP
{
    return And_Order_WP::instance();
}

add_action('plugins_loaded', 'and_order_wp');

register_activation_hook(__FILE__, array('And_Order_WP', 'activate'));
