<?php
/**
 * Plugin Name: Woo Bale Product Sender
 * Description: Manually send discounted WooCommerce products to a Bale channel with templated messages.
 * Version: 1.0.0
 * Author: VBVS
 * Text Domain: woo-bale-product-sender
 * Domain Path: /languages
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WBPS_VERSION', '1.0.0' );
define( 'WBPS_FILE', __FILE__ );
define( 'WBPS_PATH', plugin_dir_path( __FILE__ ) );
define( 'WBPS_URL', plugin_dir_url( __FILE__ ) );
define( 'WBPS_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'WooBaleProductSender\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$file           = WBPS_PATH . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			deactivate_plugins( WBPS_BASENAME );
			wp_die(
				esc_html__( 'Woo Bale Product Sender requires PHP 8.1 or higher.', 'woo-bale-product-sender' ),
				esc_html__( 'Plugin activation failed', 'woo-bale-product-sender' ),
				array( 'back_link' => true )
			);
		}

		\WooBaleProductSender\Plugin::activate();
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain( 'woo-bale-product-sender', false, dirname( WBPS_BASENAME ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						esc_html__( 'Woo Bale Product Sender requires WooCommerce to be active.', 'woo-bale-product-sender' )
					);
				}
			);

			return;
		}

		\WooBaleProductSender\Plugin::instance()->boot();
	}
);
