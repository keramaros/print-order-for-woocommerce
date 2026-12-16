<?php
/**
 * Document wrapper (HTML print view).
 *
 * Override by copying to yourtheme/kpof-print-order/document.php
 *
 * @var KPOF_Document[] $documents
 * @var bool $auto_print
 * @var string $title
 * @var string $current_locale Locale of this printout.
 * @var array $languages locale => name; empty when the user cannot switch language.
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html($title); ?></title>
    <style>
        <?php
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.EscapeOutput.OutputNotEscaped
        echo file_get_contents( KPOF_Printer::template( 'style.css' ) );
        ?>
    </style>
    <?php do_action('kpof_document_head', $documents); ?>
</head>
<body>

<div class="kpof-toolbar">
    <?php if (count($languages) > 1) : ?>
        <label class="kpof-toolbar-lang">
            <?php esc_html_e('Language', 'kpof-print-order-for-woocommerce'); ?>
            <select id="kpof-lang">
                <?php foreach ($languages as $locale => $label) : ?>
                    <option value="<?php echo esc_attr($locale); ?>" <?php selected($current_locale, $locale); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <script>
            document.getElementById('kpof-lang').addEventListener('change', function () {
                var url = new window.URL(window.location.href);
                url.searchParams.set('lang', this.value);
                window.location.href = url.toString();
            });
        </script>
    <?php endif; ?>
    <span class="kpof-toolbar-hint"><?php esc_html_e('To save as PDF, choose "Save as PDF" as the printer in the print dialog.', 'kpof-print-order-for-woocommerce'); ?></span>
    <button type="button" onclick="window.print();"><?php esc_html_e('Print / Save as PDF', 'kpof-print-order-for-woocommerce'); ?></button>
</div>

<?php
foreach ($documents as $index => $doc) {
    $is_first = 0 === $index;
    include KPOF_Printer::template('order.php');
}
?>

<?php if ($auto_print) : ?>
    <script>window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 300);
        });</script>
<?php endif; ?>
</body>
</html>
