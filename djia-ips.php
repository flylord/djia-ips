<?php
declare(strict_types=1);

/**
 * Djia IPS
 *
 * @wordpress-plugin
 * Plugin Name:  Djia IPS
 * Plugin URI:   https://biznis.co.rs/pluginovi/
 * Author URI:   https://biznis.co.rs/
 * Description:  IPS Skeniraj payment gateway for WooCommerce (Payten IPS PGW).
 * Author:       Aleksandar Ilic & Djordje Nikolic
 * Version:      1.0.0
 * License:      GPLv2 or later
 * License URI:  http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Text Domain:  djia-ips
 * Domain Path:  /languages
 * Requires PHP: 8.4
 * Requires at least: 6.2
 * Requires Plugins: woocommerce
 * WC requires at least: 11.0
 * WC tested up to: 11.0
 */

if (!defined('ABSPATH')) {
	return;
}

const DJIA_IPS_VERSION = '1.0.0';
define('DJIA_IPS_DEVELOP', true); //have to be with define because of deploy script

include_once __DIR__ . '/djia-ips-config.php';
include_once ABSPATH . 'wp-admin/includes/plugin.php';

use DjiaIps\MainDjiaIps;

function display_djia_ips_dependency_notice(): void {
	$message = __('Važno: Djia IPS neće raditi dok WooCommerce dodatak ne bude aktiviran.', 'djia-ips');
	printf('<div class="notice notice-warning is-dismissible"><p>%s</p></div>', esc_html($message));
}

if (is_plugin_active('woocommerce/woocommerce.php')) {
	$container = djia_ips_config(__FILE__);

	/* @var MainDjiaIps $main */
	$main = $container->get(MainDjiaIps::class);

	$main->init();
} else {
	add_action('admin_notices', 'display_djia_ips_dependency_notice');
}
