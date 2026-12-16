<?php
/**
 * Plugin Name:          Print Order for WooCommerce
 * Plugin URI:           https://keramaros.gr
 * Description:          Print WooCommerce orders (or save them as PDF from the browser) with shop & customer details, products, discounts, totals, shipping and payment method.
 * Version:              1.0.0
 * Requires at least:    5.8
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Keramaros Antonios, Claude (Anthropic)
 * Author URI:           https://keramaros.gr
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          kpof-print-order-for-woocommerce
 * Domain Path:          /languages
 * WC requires at least: 7.0
 * WC tested up to:      10.4
 * Update URI:           https://github.com/keramaros/print-order-for-woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

// Updates from GitHub releases (top level, so it works even if WooCommerce is inactive).
(require __DIR__ . '/includes/github-updater.php')(__FILE__);

define('KPOF_VERSION', '1.0.0');
define('KPOF_FILE', __FILE__);
define('KPOF_DIR', plugin_dir_path(__FILE__));
define('KPOF_URL', plugin_dir_url(__FILE__));

// Declare HPOS (custom order tables) compatibility.
add_action(
    'before_woocommerce_init',
    static function () {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }
);

// Load translations on init (WordPress 6.7+ warns when translations load earlier).
add_action(
    'init',
    static function () {
        load_plugin_textdomain('kpof-print-order-for-woocommerce', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
);

add_action(
    'plugins_loaded',
    static function () {
        if (!class_exists('WooCommerce')) {
            add_action(
                'admin_notices',
                static function () {
                    echo '<div class="notice notice-error"><p>' . esc_html__('KPOF Print Order requires WooCommerce to be installed and active.', 'kpof-print-order-for-woocommerce') . '</p></div>';
                }
            );
            return;
        }

        require_once KPOF_DIR . 'includes/class-kpof-settings.php';
        require_once KPOF_DIR . 'includes/class-kpof-document.php';
        require_once KPOF_DIR . 'includes/class-kpof-printer.php';
        require_once KPOF_DIR . 'includes/class-kpof-admin.php';
        require_once KPOF_DIR . 'includes/class-kpof-frontend.php';

        KPOF_Settings::init();
        KPOF_Printer::init();
        KPOF_Admin::init();
        KPOF_Frontend::init();
    }
);
