<?php
/**
 * My Account integration.
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

class KPOF_Frontend
{

    public static function init()
    {
        // The "customer_access" setting is checked inside KPOF_Printer::can_print() at runtime
        // (reading settings here, on plugins_loaded, would load translations too early).
        add_filter('woocommerce_my_account_my_orders_actions', array(__CLASS__, 'orders_actions'), 20, 2);
        add_action('woocommerce_order_details_after_order_table', array(__CLASS__, 'view_order_buttons'));
    }

    /**
     * Buttons in My Account > Orders list.
     *
     * @param array $actions Actions.
     * @param WC_Order $order Order.
     */
    public static function orders_actions($actions, $order)
    {
        if (!KPOF_Settings::get('customer_access') || !KPOF_Printer::can_print($order)) {
            return $actions;
        }
        $actions['kpof_print'] = array(
                'url' => KPOF_Printer::url($order->get_id()),
                'name' => __('Print', 'kpof-print-order-for-woocommerce'),
        );
        return $actions;
    }

    /**
     * Buttons on My Account > View order (not on the thank-you page for guests).
     *
     * @param WC_Order $order Order.
     */
    public static function view_order_buttons($order)
    {
        if (!KPOF_Settings::get('customer_access') || !is_account_page() || !is_user_logged_in() || !KPOF_Printer::can_print($order)) {
            return;
        }
        ?>
        <p class="kpof-order-buttons">
            <a class="button" target="_blank" rel="noopener" href="<?php echo esc_url(KPOF_Printer::url($order->get_id())); ?>"><?php esc_html_e('Print / Save as PDF', 'kpof-print-order-for-woocommerce'); ?></a>
        </p>
        <?php
    }
}
