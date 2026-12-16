<?php
/**
 * Uninstall: remove plugin data only if the "Delete all plugin data" setting is enabled.
 *
 * @package KPOF
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Remove plugin data for the current site, if the user opted in.
 */
function kpof_uninstall_site()
{
    global $wpdb;

    $settings = get_option('kpof_settings', array());
    if (!is_array($settings) || empty($settings['delete_data'])) {
        return; // Default: keep everything.
    }

    delete_option('kpof_settings');

    // Regular prices stored on order items at checkout (WooCommerce is not loaded during uninstall).
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query("DELETE FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key IN ('_kpof_regular_excl', '_kpof_regular_incl')");
}

if (is_multisite()) {
    foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $kpof_site_id) {
        switch_to_blog($kpof_site_id);
        kpof_uninstall_site();
        restore_current_blog();
    }
} else {
    kpof_uninstall_site();
}
