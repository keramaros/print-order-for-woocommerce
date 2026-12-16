<?php
/**
 * Settings page (WooCommerce > Print Order).
 *
 * @package KPOF
 */

if (!defined('ABSPATH')) {
    exit;
}

class KPOF_Settings
{

    const OPTION = 'kpof_settings';
    const PAGE = 'kpof-print-order';

    /** @var array|null */
    private static $cache = null;

    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'add_menu'), 60);
        add_action('admin_init', array(__CLASS__, 'register'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_filter('plugin_action_links_' . plugin_basename(KPOF_FILE), array(__CLASS__, 'action_links'));
    }

    /**
     * Default values.
     */
    public static function defaults()
    {
        return array(
                'logo_id' => 0,
                'shop_name' => '',
                'shop_address' => '',
                'shop_vat' => '',
                'shop_tax_office' => '',
                'shop_phone' => '',
                'shop_email' => '',
                'footer_text' => '',
                'col_image' => 1,
                'col_sku' => 1,
                'col_discount' => 1,
                'col_tax' => 1,
                'prices_incl_tax' => 'incl' === get_option('woocommerce_tax_display_cart') ? 1 : 0,
                'customer_note' => 0,
                'auto_print' => 1,
                'customer_access' => 1,
                'language' => '',
                'delete_data' => 0,
                'customer_fields' => __('VAT number', 'kpof-print-order-for-woocommerce') . "|_billing_vat\n" . __('Tax office', 'kpof-print-order-for-woocommerce') . '|_billing_tax_office',
        );
    }

    /**
     * Get all settings merged with defaults, or a single one.
     *
     * @param string|null $key Setting key.
     * @return mixed
     */
    public static function get($key = null)
    {
        if (null === self::$cache) {
            $saved = get_option(self::OPTION, array());
            self::$cache = wp_parse_args(is_array($saved) ? $saved : array(), self::defaults());
        }
        if (null === $key) {
            return self::$cache;
        }
        return isset(self::$cache[$key]) ? self::$cache[$key] : null;
    }

    /**
     * Forget cached settings (e.g. after switching locale, so default labels are re-translated).
     */
    public static function flush()
    {
        self::$cache = null;
    }

    /**
     * Installed languages that can be used for printing.
     *
     * @return array<string,string> locale => native name.
     */
    public static function languages()
    {
        $locales = array_merge(array('en_US', get_locale(), get_user_locale()), get_available_languages());
        $locales = array_unique(array_filter($locales));
        $out = array();
        foreach ($locales as $locale) {
            $out[$locale] = self::locale_name($locale);
        }
        asort($out);
        return $out;
    }

    /**
     * Human readable language name, without any remote request.
     *
     * @param string $locale Locale, e.g. el.
     */
    public static function locale_name($locale)
    {
        if ('en_US' === $locale) {
            return 'English (United States)';
        }
        $translations = get_site_transient('available_translations');
        if (is_array($translations) && isset($translations[$locale]['native_name'])) {
            return $translations[$locale]['native_name'];
        }
        $known = array(
                'el' => 'Ελληνικά',
                'en_GB' => 'English (UK)',
                'de_DE' => 'Deutsch',
                'fr_FR' => 'Français',
                'it_IT' => 'Italiano',
                'es_ES' => 'Español',
                'bg_BG' => 'Български',
                'ro_RO' => 'Română',
                'nl_NL' => 'Nederlands',
                'tr_TR' => 'Türkçe',
                'sq' => 'Shqip',
        );
        if (isset($known[$locale])) {
            return $known[$locale];
        }
        if (class_exists('Locale')) {
            $name = \Locale::getDisplayName($locale, $locale);
            if ($name && $name !== $locale) {
                return function_exists('mb_convert_case') ? mb_convert_case($name, MB_CASE_TITLE, 'UTF-8') : $name;
            }
        }
        return $locale;
    }

    /**
     * Default print locale: the configured language, or the store (site) language.
     * Call before any locale switch.
     */
    public static function default_locale()
    {
        $locale = (string)self::get('language');
        if ('' !== $locale && isset(self::languages()[$locale])) {
            return $locale;
        }
        return get_locale();
    }

    public static function add_menu()
    {
        add_submenu_page(
                'woocommerce',
                __('Print Order', 'kpof-print-order-for-woocommerce'),
                __('Print Order', 'kpof-print-order-for-woocommerce'),
                'manage_woocommerce',
                self::PAGE,
                array(__CLASS__, 'render_page')
        );
    }

    public static function action_links($links)
    {
        array_unshift(
                $links,
                '<a href="' . esc_url(admin_url('admin.php?page=' . self::PAGE)) . '">' . esc_html__('Settings', 'kpof-print-order-for-woocommerce') . '</a>'
        );
        return $links;
    }

    public static function enqueue($hook)
    {
        if (false === strpos((string)$hook, self::PAGE)) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_script('kpof-settings', KPOF_URL . 'assets/settings.js', array('jquery'), (string)filemtime(KPOF_DIR . 'assets/settings.js'), true);
        wp_localize_script(
                'kpof-settings',
                'kpofSettings',
                array(
                        'title' => __('Select logo', 'kpof-print-order-for-woocommerce'),
                        'button' => __('Use this image', 'kpof-print-order-for-woocommerce'),
                )
        );
    }

    public static function register()
    {
        register_setting(
                'kpof_settings_group',
                self::OPTION,
                array(
                        'type' => 'array',
                        'sanitize_callback' => array(__CLASS__, 'sanitize'),
                )
        );
    }

    /**
     * Sanitize submitted settings.
     *
     * @param mixed $input Raw input.
     * @return array
     */
    public static function sanitize($input)
    {
        $input = is_array($input) ? $input : array();
        $out = array();

        $out['logo_id'] = isset($input['logo_id']) ? absint($input['logo_id']) : 0;

        foreach (array('shop_name', 'shop_vat', 'shop_tax_office', 'shop_phone') as $key) {
            $out[$key] = isset($input[$key]) ? sanitize_text_field(wp_unslash($input[$key])) : '';
        }
        $out['shop_email'] = isset($input['shop_email']) ? sanitize_email(wp_unslash($input['shop_email'])) : '';

        foreach (array('shop_address', 'customer_fields') as $key) {
            $out[$key] = isset($input[$key]) ? sanitize_textarea_field(wp_unslash($input[$key])) : '';
        }
        $out['footer_text'] = isset($input['footer_text']) ? wp_kses_post(wp_unslash($input['footer_text'])) : '';

        foreach (array('col_image', 'col_sku', 'col_discount', 'col_tax', 'prices_incl_tax', 'customer_note', 'auto_print', 'customer_access', 'delete_data') as $key) {
            $out[$key] = empty($input[$key]) ? 0 : 1;
        }

        $language = isset($input['language']) ? sanitize_text_field(wp_unslash($input['language'])) : '';
        $out['language'] = isset(self::languages()[$language]) ? $language : '';

        self::$cache = null;
        return $out;
    }

    /**
     * Formatted WooCommerce store address (used as fallback / placeholder).
     */
    public static function wc_store_address()
    {
        $country = (string)get_option('woocommerce_default_country', '');
        $parts = explode(':', $country);
        $address = WC()->countries->get_formatted_address(
                array(
                        'address_1' => get_option('woocommerce_store_address', ''),
                        'address_2' => get_option('woocommerce_store_address_2', ''),
                        'city' => get_option('woocommerce_store_city', ''),
                        'postcode' => get_option('woocommerce_store_postcode', ''),
                        'country' => isset($parts[0]) ? $parts[0] : '',
                        'state' => isset($parts[1]) ? $parts[1] : '',
                ),
                "\n"
        );
        return trim(wp_strip_all_tags($address));
    }

    /* ---------------------------------------------------------------------
     * Rendering
     * ------------------------------------------------------------------- */

    public static function render_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $s = self::get();
        $name = self::OPTION;
        $logo = $s['logo_id'] ? wp_get_attachment_image_url($s['logo_id'], 'medium') : '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Print Order Settings', 'kpof-print-order-for-woocommerce'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('kpof_settings_group'); ?>

                <h2 class="title"><?php esc_html_e('Shop details', 'kpof-print-order-for-woocommerce'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Logo', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td>
                            <div id="kpof-logo-preview" style="margin-bottom:8px;">
                                <?php if ($logo) : ?>
                                    <img src="<?php echo esc_url($logo); ?>" style="max-height:80px;width:auto;" alt=""/>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="kpof-logo-id" name="<?php echo esc_attr($name); ?>[logo_id]" value="<?php echo esc_attr($s['logo_id']); ?>"/>
                            <button type="button" class="button" id="kpof-logo-select"><?php esc_html_e('Select logo', 'kpof-print-order-for-woocommerce'); ?></button>
                            <button type="button" class="button-link-delete" id="kpof-logo-remove" style="margin-left:8px;<?php echo $logo ? '' : 'display:none;'; ?>"><?php esc_html_e('Remove', 'kpof-print-order-for-woocommerce'); ?></button>
                        </td>
                    </tr>
                    <?php
                    self::text_row('shop_name', __('Shop name', 'kpof-print-order-for-woocommerce'), get_bloginfo('name'));
                    self::textarea_row('shop_address', __('Shop address', 'kpof-print-order-for-woocommerce'), self::wc_store_address(), __('Leave empty to use the WooCommerce store address.', 'kpof-print-order-for-woocommerce'));
                    self::text_row('shop_vat', __('VAT number', 'kpof-print-order-for-woocommerce'));
                    self::text_row('shop_tax_office', __('Tax office', 'kpof-print-order-for-woocommerce'));
                    self::text_row('shop_phone', __('Phone', 'kpof-print-order-for-woocommerce'));
                    self::text_row('shop_email', __('Email', 'kpof-print-order-for-woocommerce'), get_option('woocommerce_email_from_address'));
                    self::textarea_row('footer_text', __('Footer text', 'kpof-print-order-for-woocommerce'), '', __('E.g. bank account / IBAN, return policy, thank-you message. Basic HTML allowed.', 'kpof-print-order-for-woocommerce'));
                    ?>
                </table>

                <h2 class="title"><?php esc_html_e('Products table', 'kpof-print-order-for-woocommerce'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Columns', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td>
                            <fieldset>
                                <?php
                                self::checkbox('col_image', __('Product image', 'kpof-print-order-for-woocommerce'));
                                self::checkbox('col_sku', __('SKU', 'kpof-print-order-for-woocommerce'));
                                self::checkbox('col_discount', __('Regular price & discount', 'kpof-print-order-for-woocommerce'));
                                self::checkbox('col_tax', __('VAT', 'kpof-print-order-for-woocommerce'));
                                ?>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Prices', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td><?php self::checkbox('prices_incl_tax', __('Show product prices including VAT', 'kpof-print-order-for-woocommerce')); ?></td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e('Customer details', 'kpof-print-order-for-woocommerce'); ?></h2>
                <table class="form-table" role="presentation">
                    <?php
                    self::textarea_row(
                            'customer_fields',
                            __('Extra customer fields', 'kpof-print-order-for-woocommerce'),
                            '',
                            __('One per line, in the format Label|meta_key (e.g. VAT number|_billing_vat). Values are read from the order meta saved by your checkout plugin and printed only when not empty.', 'kpof-print-order-for-woocommerce')
                    );
                    ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('Customer note', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td><?php self::checkbox('customer_note', __('Print the note left by the customer at checkout', 'kpof-print-order-for-woocommerce')); ?></td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e('Behaviour', 'kpof-print-order-for-woocommerce'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="kpof-language"><?php esc_html_e('Print language', 'kpof-print-order-for-woocommerce'); ?></label></th>
                        <td>
                            <select id="kpof-language" name="<?php echo esc_attr($name); ?>[language]">
                                <option value="">
                                    <?php
                                    /* translators: %s: language name */
                                    echo esc_html(sprintf(__('Store language (%s)', 'kpof-print-order-for-woocommerce'), self::locale_name(get_locale())));
                                    ?>
                                </option>
                                <?php foreach (self::languages() as $locale => $label) : ?>
                                    <option value="<?php echo esc_attr($locale); ?>" <?php selected($s['language'], $locale); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Default language of the printout. Admins can switch language from the print view; customers always get this language.', 'kpof-print-order-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Auto print', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td><?php self::checkbox('auto_print', __('Open the print dialog automatically in the print view', 'kpof-print-order-for-woocommerce')); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('My Account', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td><?php self::checkbox('customer_access', __('Allow customers to print their orders from My Account', 'kpof-print-order-for-woocommerce')); ?></td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e('Uninstall', 'kpof-print-order-for-woocommerce'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Remove data', 'kpof-print-order-for-woocommerce'); ?></th>
                        <td>
                            <?php self::checkbox('delete_data', __('Delete all plugin data (settings and stored order item prices) when the plugin is deleted', 'kpof-print-order-for-woocommerce')); ?>
                            <p class="description"><?php esc_html_e('By default all data is kept, so reinstalling the plugin restores your settings. This cannot be undone.', 'kpof-print-order-for-woocommerce'); ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    private static function text_row($key, $label, $placeholder = '')
    {
        ?>
        <tr>
            <th scope="row"><label for="kpof-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td><input type="text" class="regular-text" id="kpof-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr(self::OPTION . '[' . $key . ']'); ?>" value="<?php echo esc_attr(self::get($key)); ?>" placeholder="<?php echo esc_attr($placeholder); ?>"/></td>
        </tr>
        <?php
    }

    private static function textarea_row($key, $label, $placeholder = '', $desc = '')
    {
        ?>
        <tr>
            <th scope="row"><label for="kpof-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
            <td>
                <textarea class="large-text" rows="4" id="kpof-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr(self::OPTION . '[' . $key . ']'); ?>" placeholder="<?php echo esc_attr($placeholder); ?>"><?php echo esc_textarea(self::get($key)); ?></textarea>
                <?php if ($desc) : ?>
                    <p class="description"><?php echo esc_html($desc); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private static function checkbox($key, $label)
    {
        ?>
        <label style="display:block;margin-bottom:4px;">
            <input type="checkbox" name="<?php echo esc_attr(self::OPTION . '[' . $key . ']'); ?>" value="1" <?php checked(1, (int)self::get($key)); ?> />
            <?php echo esc_html($label); ?>
        </label>
        <?php
    }
}
