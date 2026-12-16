<?php
/**
 * Prepares all printable data for a single order.
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

class KPOF_Document
{

    /** @var WC_Order */
    public $order;

    /** @var array */
    public $settings;

    /** @var bool */
    public $incl_tax;

    /**
     * @param WC_Order $order Order.
     */
    public function __construct(WC_Order $order)
    {
        $this->order = $order;
        $this->settings = KPOF_Settings::get();
        $this->incl_tax = !empty($this->settings['prices_incl_tax']);
    }

    /* ---------------------------------------------------------------------
     * Shop
     * ------------------------------------------------------------------- */

    public function shop()
    {
        $s = $this->settings;
        $address = '' !== trim($s['shop_address']) ? $s['shop_address'] : KPOF_Settings::wc_store_address();

        return apply_filters(
            'kpof_shop_data',
            array(
                'logo' => $s['logo_id'] ? $this->image_src((int)$s['logo_id'], 'medium') : '',
                'name' => '' !== $s['shop_name'] ? $s['shop_name'] : get_bloginfo('name'),
                'address' => $address,
                'vat' => $s['shop_vat'],
                'tax_office' => $s['shop_tax_office'],
                'phone' => $s['shop_phone'],
                'email' => '' !== $s['shop_email'] ? $s['shop_email'] : get_option('woocommerce_email_from_address'),
            ),
            $this->order
        );
    }

    /* ---------------------------------------------------------------------
     * Customer
     * ------------------------------------------------------------------- */

    /**
     * Extra customer fields configured as "Label|meta_key" lines.
     *
     * @return array[] List of [ 'label' => ..., 'value' => ... ].
     */
    public function customer_extra_fields()
    {
        $fields = array();
        $lines = preg_split('/\r\n|\r|\n/', (string)$this->settings['customer_fields']);

        foreach ($lines as $line) {
            if (false === strpos($line, '|')) {
                continue;
            }
            list($label, $key) = array_map('trim', explode('|', $line, 2));
            if ('' === $key) {
                continue;
            }
            $value = $this->order->get_meta($key);
            if ('' === $value && 0 !== strpos($key, '_')) {
                $value = $this->order->get_meta('_' . $key);
            }
            if (is_scalar($value) && '' !== trim((string)$value)) {
                $fields[] = array(
                    'label' => $label,
                    'value' => (string)$value,
                );
            }
        }

        return apply_filters('kpof_customer_extra_fields', $fields, $this->order);
    }

    public function billing_address()
    {
        $address = $this->order->get_formatted_billing_address();
        return $address ? $address : __('N/A', 'kpof-print-order-for-woocommerce');
    }

    public function shipping_address()
    {
        if (!$this->order->has_shipping_address()) {
            return '';
        }
        return $this->order->get_formatted_shipping_address();
    }

    /* ---------------------------------------------------------------------
     * Order data
     * ------------------------------------------------------------------- */

    public function order_data()
    {
        $order = $this->order;
        $date = $order->get_date_created();
        $rows = array(
            'number' => array(
                'label' => __('Order number', 'kpof-print-order-for-woocommerce'),
                'value' => $order->get_order_number(),
            ),
            'date' => array(
                'label' => __('Order date', 'kpof-print-order-for-woocommerce'),
                'value' => $date ? wc_format_datetime($date, get_option('date_format') . ' ' . get_option('time_format')) : '',
            ),
            'status' => array(
                'label' => __('Status', 'kpof-print-order-for-woocommerce'),
                'value' => wc_get_order_status_name($order->get_status()),
            ),
        );
        return apply_filters('kpof_order_data', $rows, $order);
    }

    public function payment_method()
    {
        return $this->order->get_payment_method_title();
    }

    public function shipping_method()
    {
        return $this->order->get_shipping_method();
    }

    /* ---------------------------------------------------------------------
     * Items
     * ------------------------------------------------------------------- */

    /**
     * Active table columns.
     */
    public function columns()
    {
        $s = $this->settings;
        $cols = array();
        if ($s['col_image']) {
            $cols['image'] = '';
        }
        $cols['product'] = __('Product', 'kpof-print-order-for-woocommerce');
        if ($s['col_sku']) {
            $cols['sku'] = __('SKU', 'kpof-print-order-for-woocommerce');
        }
        $cols['qty'] = __('Qty', 'kpof-print-order-for-woocommerce');
        if ($s['col_discount']) {
            $cols['regular'] = __('Regular price', 'kpof-print-order-for-woocommerce');
            $cols['discount'] = __('Discount', 'kpof-print-order-for-woocommerce');
        }
        $cols['price'] = __('Price', 'kpof-print-order-for-woocommerce');
        if ($s['col_tax']) {
            $cols['tax'] = __('VAT', 'kpof-print-order-for-woocommerce');
        }
        $cols['total'] = __('Total', 'kpof-print-order-for-woocommerce');

        return apply_filters('kpof_columns', $cols, $this->order);
    }

    /**
     * Prepared line items.
     *
     * @return array[]
     */
    public function items()
    {
        $order = $this->order;
        $currency = array('currency' => $order->get_currency());
        $items = array();

        foreach ($order->get_items('line_item') as $item_id => $item) {
            /** @var WC_Order_Item_Product $item */
            $product = $item->get_product();
            $qty = max(1, (int)$item->get_quantity());

            $line_total = (float)$item->get_total();
            $line_tax = (float)$item->get_total_tax();
            $line_total_out = $this->incl_tax ? $line_total + $line_tax : $line_total;
            $unit_final = $line_total_out / $qty;

            // Unit price before coupons (what the product cost in the cart).
            $unit_subtotal = $this->incl_tax
                ? ((float)$item->get_subtotal() + (float)$item->get_subtotal_tax()) / $qty
                : (float)$item->get_subtotal() / $qty;

            $regular = $this->regular_unit_price($item, $product);
            if (null === $regular || $regular < $unit_subtotal) {
                $regular = $unit_subtotal;
            }

            $discount_unit = max(0, $regular - $unit_final);
            $discount = $discount_unit * $qty;
            $discount_pct = $regular > 0 ? ($discount_unit / $regular) * 100 : 0;

            $image = '';
            if ($product && $this->settings['col_image']) {
                $image_id = $product->get_image_id();
                if (!$image_id && $product->get_parent_id()) {
                    $parent = wc_get_product($product->get_parent_id());
                    $image_id = $parent ? $parent->get_image_id() : 0;
                }
                $image = $image_id ? $this->image_src((int)$image_id, 'thumbnail') : '';
            }

            $items[$item_id] = apply_filters(
                'kpof_item_data',
                array(
                    'item' => $item,
                    'product' => $product,
                    'name' => $item->get_name(),
                    'meta' => wc_display_item_meta(
                        $item,
                        array(
                            'echo' => false,
                            'before' => '<div class="item-meta">',
                            'after' => '</div>',
                            'separator' => '<br>',
                        )
                    ),
                    'sku' => $product ? $product->get_sku() : '',
                    'image' => $image,
                    'qty' => $item->get_quantity(),
                    'refunded_qty' => $order->get_qty_refunded_for_item($item_id),
                    'regular' => wc_price($regular, $currency),
                    'discount' => $discount > 0.004 ? '-' . wc_price($discount, $currency) : '',
                    'discount_pct' => $discount > 0.004 ? wc_format_decimal($discount_pct, 0) . '%' : '',
                    'price' => wc_price($unit_final, $currency),
                    'tax' => wc_price($line_tax, $currency),
                    'tax_rate' => $this->item_tax_rate($item),
                    'total' => wc_price($line_total_out, $currency),
                ),
                $item,
                $order
            );
        }

        return $items;
    }

    /**
     * Regular unit price (incl/excl tax as configured). Uses the value
     * stored at checkout when available, otherwise the product's current
     * regular price.
     *
     * @param WC_Order_Item_Product $item Item.
     * @param WC_Product|false $product Product.
     * @return float|null
     */
    private function regular_unit_price($item, $product)
    {
        $stored = $item->get_meta($this->incl_tax ? '_kpof_regular_incl' : '_kpof_regular_excl');
        if ('' !== $stored && null !== $stored) {
            return (float)$stored;
        }
        if (!$product) {
            return null;
        }
        $regular = $product->get_regular_price();
        if ('' === $regular) {
            return null;
        }
        $args = array(
            'qty' => 1,
            'price' => (float)$regular,
        );
        return (float)($this->incl_tax ? wc_get_price_including_tax($product, $args) : wc_get_price_excluding_tax($product, $args));
    }

    /**
     * Tax rate label(s) of an item, e.g. "24%".
     *
     * @param WC_Order_Item_Product $item Item.
     */
    private function item_tax_rate($item)
    {
        $taxes = $item->get_taxes();
        $rates = array();
        if (!empty($taxes['total'])) {
            foreach ($taxes['total'] as $rate_id => $amount) {
                if ('' === $amount || 0.0 === (float)$amount) {
                    continue;
                }
                $percent = WC_Tax::get_rate_percent_value($rate_id);
                if ($percent) {
                    $rates[] = wc_format_decimal($percent, 2, true) . '%';
                }
            }
        }
        return implode(' + ', array_unique($rates));
    }

    /* ---------------------------------------------------------------------
     * Totals
     * ------------------------------------------------------------------- */

    public function totals()
    {
        $totals = $this->order->get_order_item_totals($this->incl_tax ? 'incl' : 'excl');
        unset($totals['payment_method']); // Printed separately.
        return apply_filters('kpof_totals', $totals, $this->order);
    }

    public function customer_note()
    {
        return $this->settings['customer_note'] ? $this->order->get_customer_note() : '';
    }

    public function footer()
    {
        return $this->settings['footer_text'];
    }

    /* ---------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------- */

    /**
     * Image URL for an attachment.
     *
     * @param int $attachment_id Attachment ID.
     * @param string $size Image size.
     */
    public function image_src($attachment_id, $size)
    {
        $url = wp_get_attachment_image_url($attachment_id, $size);
        return $url ? $url : '';
    }
}
