<?php

/**
 * Plugin Name: WooCommerce ZonaPagos Payments Gateway
 * Plugin URI: https://zonavirtual.com/
 * Description: Pagos seguros con tarjetas débito (PSE) y tarjetas de crédito a través de <a href="http://www.zonavirtual.com/" target="_blank">Zonapagos</a>.
 * Version: 5.0.0
 *
 * Author: ZonaVirtual S.A.
 * Author URI: https://zonavirtual.com/
 *
 * Text Domain: woocommerce-gateway-zonapagos
 * Domain Path: /i18n/languages/
 *
 * Requires at least: 4.2
 * Tested up to: 4.9
 *
 * Copyright: © Copyright Zona Virtual S.A. – zonapagos 1998 – 2023  – Todos los derechos reservados.
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

/**
 * WC ZonaPagos Payment gateway plugin class.
 *
 * @class WC_ZonaPagos_Payments
 */
class WC_ZonaPagos_Payments
{

	/**
	 * Plugin bootstrapping.
	 */
	public static function init()
	{
		// ZonaPagos Payments gateway class.
		add_action('plugins_loaded', array(__CLASS__, 'includes'), 0);

		// Make the ZonaPagos Payments gateway available to WC.
		add_filter('woocommerce_payment_gateways', array(__CLASS__, 'add_gateway'));

		// Registers WooCommerce Blocks integration.
		add_action('woocommerce_blocks_loaded', array(__CLASS__, 'woocommerce_gateway_zonapagos_woocommerce_block_support'));


		add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {

			array_unshift(
					$links,
					sprintf(
							'<a href="%1$s">%2$s</a>',
							admin_url('admin.php?page=wc-settings&tab=checkout&section=zonapagos'),
							__('Settings', 'woocommerce-gateway-zonapagos')
					)
			);
	
			return $links;
		});

	}

	/**
	 * Add the ZonaPagos Payment gateway to the list of available gateways.
	 *
	 * @param array
	 */
	public static function add_gateway($gateways)
	{

		$options = get_option('woocommerce_zonapagos_settings', array());

		if (isset($options['hide_for_non_admin_users'])) {
			$hide_for_non_admin_users = $options['hide_for_non_admin_users'];
		} else {
			$hide_for_non_admin_users = 'no';
		}

		if (('yes' === $hide_for_non_admin_users && current_user_can('manage_options')) || 'no' === $hide_for_non_admin_users) {
			$gateways[] = 'WC_Gateway_ZonaPagos';
		}
		return $gateways;
	}

	/**
	 * Plugin includes.
	 */
	public static function includes()
	{

		// Make the WC_Gateway_ZonaPagos class available.
		if (class_exists('WC_Payment_Gateway')) {
			require_once 'includes/class-wc-gateway-zonapagos.php';
		}
	}

	/**
	 * Plugin url.
	 *
	 * @return string
	 */
	public static function plugin_url()
	{
		return untrailingslashit(plugins_url('/', __FILE__));
	}

	/**
	 * Plugin url.
	 *
	 * @return string
	 */
	public static function plugin_abspath()
	{
		return trailingslashit(plugin_dir_path(__FILE__));
	}

	/**
	 * Registers WooCommerce Blocks integration.
	 *
	 */
	public static function woocommerce_gateway_zonapagos_woocommerce_block_support()
	{
		if (class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
			require_once 'includes/blocks/class-wc-zonapagos-payments-blocks.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function (Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry) {
					$payment_method_registry->register(new WC_Gateway_ZonaPagos_Blocks_Support());
				}
			);
		}
	}
}

WC_ZonaPagos_Payments::init();
