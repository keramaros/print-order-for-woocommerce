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
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));

        // "Print" column in the orders list (WooCommerce hides its own "Actions" column by default).
        add_filter('manage_woocommerce_page_wc-orders_columns', array(__CLASS__, 'add_column'), 20); // HPOS.
        add_action('manage_woocommerce_page_wc-orders_custom_column', array(__CLASS__, 'render_column'), 10, 2);
        add_filter('manage_edit-shop_order_columns', array(__CLASS__, 'add_column'), 20); // Legacy.
        add_action('manage_shop_order_posts_custom_column', array(__CLASS__, 'render_column'), 10, 2);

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
        wp_enqueue_style('kpof-admin', KPOF_URL . 'assets/admin.css', array(), (string)filemtime(KPOF_DIR . 'assets/admin.css'));
        wp_enqueue_script('kpof-admin', KPOF_URL . 'assets/admin.js', array('jquery'), (string)filemtime(KPOF_DIR . 'assets/admin.js'), true);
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
     * Add the "Print" column after the order status (or at the end).
     *
     * @param array $columns Columns.
     * @return array
     */
    public static function add_column($columns)
    {
        $new = array();
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ('order_status' === $key) {
                $new['kpof_print'] = __('Print', 'kpof-print-order-for-woocommerce');
            }
        }
        if (!isset($new['kpof_print'])) {
            $new['kpof_print'] = __('Print', 'kpof-print-order-for-woocommerce');
        }
        return $new;
    }

    /**
     * Render the "Print" column.
     *
     * @param string $column Column key.
     * @param WC_Order|int $order_or_id Order (HPOS) or post ID (legacy).
     */
    public static function render_column($column, $order_or_id)
    {
        if ('kpof_print' !== $column) {
            return;
        }
        $order_id = $order_or_id instanceof WC_Order ? $order_or_id->get_id() : absint($order_or_id);
        if (!$order_id) {
            return;
        }
        $label = __('Print order', 'kpof-print-order-for-woocommerce');
        printf(
                '<a class="button kpof-print-button" href="%1$s" target="_blank" rel="noopener" title="%2$s" aria-label="%2$s"><span class="dashicons dashicons-printer"></span></a>',
                esc_url(KPOF_Printer::url($order_id)),
                esc_attr($label)
        );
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
