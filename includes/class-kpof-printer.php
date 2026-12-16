<?php
/**
 * Print endpoint: permission checks and HTML print view output.
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

class KPOF_Printer
{

    const ACTION = 'kpof_print';

    /** @var string Locale used for the current print request. */
    private static $locale = '';

    public static function init()
    {
        add_action('admin_post_' . self::ACTION, array(__CLASS__, 'handle'));

        // Store the regular price of each item at checkout, so discounts stay accurate later.
        add_action('woocommerce_checkout_create_order_line_item', array(__CLASS__, 'store_regular_price'), 10, 4);
    }

    /**
     * Build a print URL.
     *
     * @param int[]|int $order_ids Order ID(s).
     */
    public static function url($order_ids)
    {
        $order_ids = array_filter(array_map('absint', (array)$order_ids));
        return add_query_arg(
            array(
                'action' => self::ACTION,
                'orders' => implode(',', $order_ids),
                '_wpnonce' => wp_create_nonce(self::ACTION),
            ),
            admin_url('admin-post.php')
        );
    }

    /**
     * Can the current user print this order?
     *
     * @param WC_Order $order Order.
     */
    public static function can_print(WC_Order $order)
    {
        if (current_user_can('edit_shop_orders') || current_user_can('manage_woocommerce')) {
            return true;
        }
        if (KPOF_Settings::get('customer_access') && is_user_logged_in()) {
            return (int)$order->get_customer_id() === get_current_user_id();
        }
        return false;
    }

    public static function handle()
    {
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, self::ACTION)) {
            wp_die(esc_html__('The link has expired. Please go back and try again.', 'kpof-print-order-for-woocommerce'), '', array('response' => 403));
        }

        $ids = isset($_GET['orders']) ? array_filter(array_map('absint', explode(',', sanitize_text_field(wp_unslash($_GET['orders']))))) : array();

        $orders = array();
        foreach (array_unique($ids) as $id) {
            $order = wc_get_order($id);
            if (!$order || !is_a($order, 'WC_Order') || 'shop_order_refund' === $order->get_type()) {
                continue;
            }
            if (!self::can_print($order)) {
                wp_die(esc_html__('You are not allowed to print this order.', 'kpof-print-order-for-woocommerce'), '', array('response' => 403));
            }
            $orders[] = $order;
        }

        if (empty($orders)) {
            wp_die(esc_html__('No orders selected.', 'kpof-print-order-for-woocommerce'), '', array('response' => 404));
        }

        self::switch_language(self::requested_locale());

        nocache_headers();
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
        echo self::render($orders); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in templates.
        exit;
    }

    /**
     * Can the current user pick the print language? (shop managers / admins)
     */
    public static function can_choose_language()
    {
        return current_user_can('edit_shop_orders') || current_user_can('manage_woocommerce');
    }

    /**
     * Locale for this print request: ?lang= (admins only) or the default print language.
     */
    private static function requested_locale()
    {
        $default = KPOF_Settings::default_locale();
        if (!self::can_choose_language() || empty($_GET['lang'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in handle().
            return $default;
        }
        $lang = sanitize_text_field(wp_unslash($_GET['lang'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset(KPOF_Settings::languages()[$lang]) ? $lang : $default;
    }

    /**
     * Switch WordPress, WooCommerce and this plugin to the given locale.
     *
     * @param string $locale Locale.
     */
    private static function switch_language($locale)
    {
        self::$locale = $locale;

        switch_to_locale($locale); // Core strings, dates (month names), get_locale().

        // Plugin translations are loaded from explicit file paths. (Since WP 6.7
        // load_plugin_textdomain() only registers a path for just-in-time loading,
        // which does not follow a locale chosen at runtime.)
        self::reload_textdomain(
            'kpof-print-order-for-woocommerce',
            $locale,
            array(
                WP_LANG_DIR . '/plugins/kpof-print-order-for-woocommerce-' . $locale . '.mo',
                KPOF_DIR . 'languages/kpof-print-order-for-woocommerce-' . $locale . '.mo',
            )
        );

        // WooCommerce: totals labels, order statuses, etc.
        $wc_paths = array(
            WP_LANG_DIR . '/woocommerce/woocommerce-' . $locale . '.mo',
            WP_LANG_DIR . '/plugins/woocommerce-' . $locale . '.mo',
        );
        if (defined('WC_PLUGIN_FILE')) {
            $wc_paths[] = dirname(WC_PLUGIN_FILE) . '/i18n/languages/woocommerce-' . $locale . '.mo';
        }
        self::reload_textdomain('woocommerce', $locale, $wc_paths);

        KPOF_Settings::flush(); // Re-translate default labels.
    }

    /**
     * Replace a text domain's translations with those of $locale.
     * For en_US (or when no file exists) the domain stays unloaded, i.e. English.
     *
     * @param string $domain Text domain.
     * @param string $locale Locale.
     * @param string[] $paths Candidate .mo files; all existing ones are merged (first wins).
     */
    private static function reload_textdomain($domain, $locale, array $paths)
    {
        // Not "reloadable": stops just-in-time loading from bringing back the previous language.
        unload_textdomain($domain);

        if ('en_US' === $locale) {
            return;
        }
        foreach ($paths as $path) {
            if (is_readable($path)) {
                load_textdomain($domain, $path, $locale);
            }
        }
    }

    /**
     * Render the full HTML document.
     *
     * @param WC_Order[] $orders Orders.
     */
    public static function render(array $orders)
    {
        $documents = array();
        foreach ($orders as $order) {
            $documents[] = new KPOF_Document($order);
        }

        $auto_print = (bool)KPOF_Settings::get('auto_print');
        $title = self::title($orders);
        $current_locale = self::$locale ? self::$locale : get_locale();
        $languages = self::can_choose_language() ? KPOF_Settings::languages() : array();

        ob_start();
        include self::template('document.php');
        return ob_get_clean();
    }

    /**
     * Locate a template; themes can override in yourtheme/kpof-print-order/.
     *
     * @param string $name File name.
     */
    public static function template($name)
    {
        $theme_file = locate_template('kpof-print-order/' . $name);
        return $theme_file ? $theme_file : KPOF_DIR . 'templates/' . $name;
    }

    /**
     * Page title; browsers use it as the default file name for "Save as PDF".
     *
     * @param WC_Order[] $orders Orders.
     */
    private static function title(array $orders)
    {
        if (1 === count($orders)) {
            /* translators: %s: order number */
            return sprintf(__('Order #%s', 'kpof-print-order-for-woocommerce'), $orders[0]->get_order_number());
        }
        return __('Orders', 'kpof-print-order-for-woocommerce');
    }

    /**
     * Save the item's regular unit price (incl. and excl. tax) at checkout.
     *
     * @param WC_Order_Item_Product $item Item.
     * @param string $cart_item_key Cart key.
     * @param array $values Cart item.
     * @param WC_Order $order Order.
     */
    public static function store_regular_price($item, $cart_item_key, $values, $order)
    {
        $product = isset($values['data']) ? $values['data'] : null;
        if (!$product instanceof WC_Product) {
            return;
        }
        $regular = $product->get_regular_price();
        if ('' === $regular || null === $regular) {
            return;
        }
        $args = array(
            'qty' => 1,
            'price' => (float)$regular,
        );
        $item->add_meta_data('_kpof_regular_excl', wc_format_decimal(wc_get_price_excluding_tax($product, $args)), true);
        $item->add_meta_data('_kpof_regular_incl', wc_format_decimal(wc_get_price_including_tax($product, $args)), true);
    }
}
