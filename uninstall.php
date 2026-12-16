<?php
/**
 * Uninstall: remove plugin settings.
 *
 * @package KPOF
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('kpof_settings');
