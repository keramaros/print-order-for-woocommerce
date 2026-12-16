<?php
/**
 * Single order body.
 *
 * Override by copying to yourtheme/kpof-print-order/order.php
 *
 * @var KPOF_Document $doc
 * @var bool $is_first
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

$order = $doc->order;
$shop = $doc->shop();
$columns = $doc->columns();
$items = $doc->items();
$extra = $doc->customer_extra_fields();
$shipping = $doc->shipping_address();
$note = $doc->customer_note();
$footer = $doc->footer();
?>
<div class="kpof-order<?php echo $is_first ? '' : ' kpof-page-break'; ?>">

    <?php do_action('kpof_before_order', $order, $doc); ?>

    <!-- Header: shop + order data -->
    <table class="kpof-header">
        <tr>
            <td class="kpof-shop">
                <?php if ($shop['logo']) : ?>
                    <img class="kpof-logo" src="<?php echo esc_attr($shop['logo']); ?>" alt="<?php echo esc_attr($shop['name']); ?>">
                <?php endif; ?>
                <div class="kpof-shop-name"><?php echo esc_html($shop['name']); ?></div>
                <?php if ($shop['address']) : ?>
                    <div><?php echo nl2br(esc_html($shop['address'])); ?></div>
                <?php endif; ?>
                <?php if ($shop['vat'] || $shop['tax_office']) : ?>
                    <div>
                        <?php if ($shop['vat']) : ?>
                            <?php esc_html_e('VAT number', 'kpof-print-order-for-woocommerce'); ?>: <?php echo esc_html($shop['vat']); ?>
                        <?php endif; ?>
                        <?php if ($shop['vat'] && $shop['tax_office']) : ?> &middot; <?php endif; ?>
                        <?php if ($shop['tax_office']) : ?>
                            <?php esc_html_e('Tax office', 'kpof-print-order-for-woocommerce'); ?>: <?php echo esc_html($shop['tax_office']); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($shop['phone']) : ?>
                    <div><?php esc_html_e('Phone', 'kpof-print-order-for-woocommerce'); ?>: <?php echo esc_html($shop['phone']); ?></div>
                <?php endif; ?>
                <?php if ($shop['email']) : ?>
                    <div><?php echo esc_html($shop['email']); ?></div>
                <?php endif; ?>
            </td>
            <td class="kpof-order-data">
                <h1>
                    <?php
                    /* translators: %s: order number */
                    echo esc_html(sprintf(__('Order #%s', 'kpof-print-order-for-woocommerce'), $order->get_order_number()));
                    ?>
                </h1>
                <table>
                    <?php foreach ($doc->order_data() as $key => $row) : ?>
                        <tr class="kpof-od-<?php echo esc_attr($key); ?>">
                            <th><?php echo esc_html($row['label']); ?>:</th>
                            <td><?php echo esc_html($row['value']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </td>
        </tr>
    </table>

    <!-- Customer -->
    <table class="kpof-addresses">
        <tr>
            <td class="kpof-billing">
                <h3><?php esc_html_e('Billing details', 'kpof-print-order-for-woocommerce'); ?></h3>
                <div><?php echo wp_kses_post($doc->billing_address()); ?></div>
                <?php foreach ($extra as $field) : ?>
                    <div><?php echo esc_html($field['label']); ?>: <?php echo esc_html($field['value']); ?></div>
                <?php endforeach; ?>
                <?php if ($order->get_billing_email()) : ?>
                    <div><?php echo esc_html($order->get_billing_email()); ?></div>
                <?php endif; ?>
                <?php if ($order->get_billing_phone()) : ?>
                    <div><?php esc_html_e('Phone', 'kpof-print-order-for-woocommerce'); ?>: <?php echo esc_html($order->get_billing_phone()); ?></div>
                <?php endif; ?>
            </td>
            <td class="kpof-shipping">
                <?php if ($shipping) : ?>
                    <h3><?php esc_html_e('Shipping address', 'kpof-print-order-for-woocommerce'); ?></h3>
                    <div><?php echo wp_kses_post($shipping); ?></div>
                    <?php if ($order->get_shipping_phone()) : ?>
                        <div><?php esc_html_e('Phone', 'kpof-print-order-for-woocommerce'); ?>: <?php echo esc_html($order->get_shipping_phone()); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php do_action('kpof_before_items', $order, $doc); ?>

    <!-- Products -->
    <table class="kpof-items">
        <thead>
        <tr>
            <?php foreach ($columns as $key => $label) : ?>
                <th class="kpof-col-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></th>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item_id => $item) : ?>
            <tr>
                <?php foreach ($columns as $key => $label) : ?>
                    <td class="kpof-col-<?php echo esc_attr($key); ?>">
                        <?php
                        switch ($key) {
                            case 'image':
                                if ($item['image']) {
                                    echo '<img src="' . esc_attr($item['image']) . '" alt="">';
                                }
                                break;
                            case 'product':
                                echo '<div class="kpof-item-name">' . esc_html($item['name']) . '</div>';
                                echo wp_kses_post($item['meta']);
                                break;
                            case 'sku':
                                echo esc_html($item['sku']);
                                break;
                            case 'qty':
                                echo esc_html($item['qty']);
                                if ($item['refunded_qty']) {
                                    echo '<div class="kpof-refunded">' . esc_html($item['refunded_qty']) . '</div>';
                                }
                                break;
                            case 'regular':
                                echo wp_kses_post($item['regular']);
                                break;
                            case 'discount':
                                if ($item['discount']) {
                                    echo wp_kses_post($item['discount']);
                                    echo '<div class="kpof-small">(' . esc_html($item['discount_pct']) . ')</div>';
                                }
                                break;
                            case 'price':
                                echo wp_kses_post($item['price']);
                                break;
                            case 'tax':
                                echo wp_kses_post($item['tax']);
                                if ($item['tax_rate']) {
                                    echo '<div class="kpof-small">(' . esc_html($item['tax_rate']) . ')</div>';
                                }
                                break;
                            case 'total':
                                echo wp_kses_post($item['total']);
                                break;
                            default:
                                do_action('kpof_item_column_' . $key, $item, $order, $doc);
                        }
                        ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Shipping / payment + totals -->
    <table class="kpof-summary">
        <tr>
            <td class="kpof-methods">
                <?php if ($doc->shipping_method()) : ?>
                    <h3><?php esc_html_e('Shipping method', 'kpof-print-order-for-woocommerce'); ?></h3>
                    <p><?php echo esc_html($doc->shipping_method()); ?></p>
                <?php endif; ?>
                <?php if ($doc->payment_method()) : ?>
                    <h3><?php esc_html_e('Payment method', 'kpof-print-order-for-woocommerce'); ?></h3>
                    <p><?php echo esc_html($doc->payment_method()); ?></p>
                <?php endif; ?>
                <?php if ($note) : ?>
                    <h3><?php esc_html_e('Customer note', 'kpof-print-order-for-woocommerce'); ?></h3>
                    <p><?php echo nl2br(esc_html($note)); ?></p>
                <?php endif; ?>
            </td>
            <td class="kpof-totals-cell">
                <table class="kpof-totals">
                    <?php foreach ($doc->totals() as $key => $total) : ?>
                        <tr class="kpof-total-<?php echo esc_attr($key); ?>">
                            <th><?php echo wp_kses_post($total['label']); ?></th>
                            <td><?php echo wp_kses_post($total['value']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </td>
        </tr>
    </table>

    <?php do_action('kpof_after_totals', $order, $doc); ?>

    <?php if ($footer) : ?>
        <div class="kpof-footer"><?php echo wp_kses_post(wpautop($footer)); ?></div>
    <?php endif; ?>

    <?php do_action('kpof_after_order', $order, $doc); ?>
</div>
