# Print Order for WooCommerce

Print WooCommerce orders as a clean A4 page, or save them as PDF from the browser's print dialog. Each printout includes the shop and customer details, products, discounts, totals, shipping and payment method.

It's a lightweight alternative to full invoicing plugins: no external libraries and no PDF engine. It renders an HTML page that is optimised for printing.

- **Author:** Keramaros Antonios ([keramaros.gr](https://keramaros.gr))
- **License:** GPLv2 or later
- **Text domain:** `kpof-print-order-for-woocommerce` (Greek translation included)

## Requirements

|             | Minimum                 |
|-------------|-------------------------|
| WordPress   | 5.8                     |
| PHP         | 7.4                     |
| WooCommerce | 7.0 (tested up to 10.4) |

Supports HPOS (High-Performance Order Storage / custom order tables) and the legacy post-based order storage.

## Installation

### From a ZIP file

1. In WordPress admin, go to **Plugins > Add New > Upload Plugin**.
2. Choose the plugin ZIP and click **Install Now**.
3. Click **Activate**.

### Manually

1. Copy the `kpof-print-order-for-woocommerce` folder to `/wp-content/plugins/`.
2. Activate **Print Order for WooCommerce** from **Plugins**.

### After activation

Go to **WooCommerce > Print Order** (or use the **Settings** link on the Plugins screen) to configure the plugin.

WooCommerce must be installed and active. If it isn't, the plugin shows an admin notice and stays inactive.

## Features

### Where you can print from

- **Order edit screen:** a "Print" meta box with a print button.
- **Orders list:** a "Print" column with a button for each order.
- **Bulk action:** select several orders and choose **Print orders**. Each order prints on its own page.
- **My Account (optional):** customers can print their own orders from the orders list and the order details page.

### What the printout contains

- **Shop header:** logo, name, address, VAT number, tax office, phone and email.
- **Customer:** billing and shipping details, plus extra order meta fields (e.g. VAT number, tax office) configured as `Label|meta_key` lines.
- **Order data:** order number, date, status, shipping method and payment method.
- **Products table:** image, name, variation attributes, SKU, quantity, regular price, discount (amount and %), final price, VAT and line total. You can turn the optional columns on or off.
- **Totals:** subtotal, discount, shipping, fees, taxes, refunds and total.
- **Customer note** (optional) and a custom **footer text** (e.g. IBAN or return policy; basic HTML allowed).

### Printing

- A4 print view with an optional **auto-print** that opens the print dialog automatically.
- **Save as PDF** from the browser print dialog.
- **Print language:** set a default language for printouts. Admins and shop managers can switch language from the print view; customers always get the default.
- When an order is placed, the plugin saves each product's regular price on the order item. This means discounts still print correctly after the product's price changes later.

## Settings

**WooCommerce > Print Order**

| Section          | Option                                                                      | Default                                                              |
|------------------|-----------------------------------------------------------------------------|----------------------------------------------------------------------|
| Shop details     | Logo, shop name, address, VAT number, tax office, phone, email, footer text | Empty fields fall back to the WooCommerce store data where available |
| Products table   | Columns: product image, SKU, regular price & discount, VAT                  | All on                                                               |
|                  | Show product prices including VAT                                           | Follows the WooCommerce cart tax display setting                     |
| Customer details | Extra customer fields (`Label\|meta_key`, one per line)                     | `VAT number\|_billing_vat`, `Tax office\|_billing_tax_office`        |
|                  | Print the customer note                                                     | Off                                                                  |
| Behaviour        | Print language                                                              | Store language                                                       |
|                  | Auto print                                                                  | On                                                                   |
|                  | Allow customers to print from My Account                                    | On                                                                   |
| Uninstall        | Delete all plugin data when the plugin is deleted                           | Off                                                                  |

## Permissions

- Users with `edit_shop_orders` or `manage_woocommerce` (admins and shop managers) can print any order.
- Logged-in customers can print **only their own** orders, and only if "Allow customers to print from My Account" is enabled.
- Print links are protected with a WordPress nonce.

## Customisation

### Template overrides

Copy any of these files from the plugin's `templates/` folder to `yourtheme/kpof-print-order/` and edit them there:

- `document.php`: the page wrapper (head, toolbar, one or more orders)
- `order.php`: a single order
- `style.css`: print styles

### Filters

| Filter                       | Purpose                                   |
|------------------------------|-------------------------------------------|
| `kpof_shop_data`             | Shop header data                          |
| `kpof_customer_extra_fields` | Extra customer fields (`$fields, $order`) |
| `kpof_order_data`            | Order info rows (`$rows, $order`)         |
| `kpof_columns`               | Products table columns (`$cols, $order`)  |
| `kpof_item_data`             | Data for each product row                 |
| `kpof_totals`                | Totals rows (`$totals, $order`)           |

### Actions

| Action                                   | Location                                                                                 |
|------------------------------------------|------------------------------------------------------------------------------------------|
| `kpof_document_head`                     | Inside `<head>` of the print page (`$documents`)                                         |
| `kpof_before_order` / `kpof_after_order` | Around each order (`$order, $doc`)                                                       |
| `kpof_before_items`                      | Before the products table                                                                |
| `kpof_item_column_{key}`                 | Render a custom column added via `kpof_columns` (`$item` row data array, `$order, $doc`) |
| `kpof_after_totals`                      | After the totals                                                                         |

Example: add a custom column.

```php
add_filter('kpof_columns', function ($cols) {
    $cols['weight'] = __('Weight', 'my-theme');
    return $cols;
});

// $item is the row data array from kpof_item_data ('item' => WC_Order_Item_Product, 'product' => WC_Product|false, ...).
add_action('kpof_item_column_weight', function ($item) {
    $product = $item['product'];
    echo $product ? esc_html(wc_format_weight($product->get_weight())) : '';
});
```

## Uninstall

By default, deleting the plugin **keeps** all its data, so reinstalling it restores your settings.

To remove everything, enable **WooCommerce > Print Order > Uninstall > Delete all plugin data** and save **before** deleting the plugin. This removes:

- the `kpof_settings` option
- the regular prices stored on order items (`_kpof_regular_excl`, `_kpof_regular_incl`)

On multisite, each site follows its own setting.

## Translations

Translation files are in `languages/`. A `.pot` template and a Greek (`el`) translation are included. To add a language, translate the `.pot` file with a tool such as Poedit and save the result as `kpof-print-order-for-woocommerce-{locale}.po/.mo` in that folder.
