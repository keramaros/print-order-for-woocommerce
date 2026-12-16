<?php
/**
 * Admin integration: order metabox, list row action, bulk actions.
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

class KPOF_Admin
{

    public static function init()
    {
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_box'), 30);
        add_filter('woocommerce_admin_order_actions', array(__CLASS__, 'row_actions'), 20, 2);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));

        // Bulk actions: legacy (posts) and HPOS order screens.
        foreach (array('edit-shop_order', 'woocommerce_page_wc-orders') as $screen) {
            add_filter('bulk_actions-' . $screen, array(__CLASS__, 'bulk_actions'), 20);
            add_filter('handle_bulk_actions-' . $screen, array(__CLASS__, 'handle_bulk_action'), 10, 3);
        }
    }

    private static function is_order_screen()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) {
            return false;
        }
        return in_array($screen->id, array('edit-shop_order', 'shop_order', 'woocommerce_page_wc-orders'), true);
    }

    public static function enqueue()
    {
        if (!self::is_order_screen()) {
            return;
        }
        wp_enqueue_style('kpof-admin', KPOF_URL . 'assets/admin.css', array(), KPOF_VERSION);
        wp_enqueue_script('kpof-admin', KPOF_URL . 'assets/admin.js', array('jquery'), KPOF_VERSION, true);
        wp_localize_script(
                'kpof-admin',
                'kpofAdmin',
                array(
                        'printUrl' => KPOF_Printer::url(array()),
                        'noSelected' => __('Please select at least one order.', 'kpof-print-order-for-woocommerce'),
                )
        );
    }

    public static function add_meta_box()
    {
        foreach (array('shop_order', 'woocommerce_page_wc-orders') as $screen) {
            add_meta_box(
                    'kpof-print-order',
                    __('Print order', 'kpof-print-order-for-woocommerce'),
                    array(__CLASS__, 'render_meta_box'),
                    $screen,
                    'side',
                    'high'
            );
        }
    }

    /**
     * @param WP_Post|WC_Order $post_or_order Post (legacy) or order (HPOS).
     */
    public static function render_meta_box($post_or_order)
    {
        $order_id = $post_or_order instanceof WC_Order ? $post_or_order->get_id() : ($post_or_order->ID ?? 0);
        if (!$order_id) {
            return;
        }
        ?>
        <p class="kpof-metabox-buttons">
            <a class="button button-primary" target="_blank" rel="noopener" href="<?php echo esc_url(KPOF_Printer::url($order_id)); ?>">
                <span class="dashicons dashicons-printer"></span> <?php esc_html_e('Print / Save as PDF', 'kpof-print-order-for-woocommerce'); ?>
            </a>
        </p>
        <?php
    }

    /**
     * Add a print button to the "Actions" column of the orders list.
     *
     * @param array $actions Actions.
     * @param WC_Order $order Order.
     */
    public static function row_actions($actions, $order)
    {
        $actions['kpof_print'] = array(
                'url' => KPOF_Printer::url($order->get_id()),
                'name' => __('Print order', 'kpof-print-order-for-woocommerce'),
                'action' => 'kpof_print',
        );
        return $actions;
    }

    public static function bulk_actions($actions)
    {
        $actions['kpof_print'] = __('Print orders', 'kpof-print-order-for-woocommerce');
        return $actions;
    }

    /**
     * Fallback when JavaScript is disabled: redirect to the print URL.
     *
     * @param string $redirect Redirect URL.
     * @param string $action Action.
     * @param array $ids Selected IDs.
     */
    public static function handle_bulk_action($redirect, $action, $ids)
    {
        if ('kpof_print' !== $action || empty($ids)) {
            return $redirect;
        }
        return KPOF_Printer::url($ids);
    }
}
