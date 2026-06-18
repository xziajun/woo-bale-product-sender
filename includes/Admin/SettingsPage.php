<?php
/**
 * Admin settings page.
 *
 * @package WooBaleProductSender\Admin
 */

declare(strict_types=1);

namespace WooBaleProductSender\Admin;

use WooBaleProductSender\Logger;
use WooBaleProductSender\PlaceholderRegistry;
use WooBaleProductSender\Settings;
use WooBaleProductSender\Support\View;

final class SettingsPage {
	private Settings $settings;
	private Logger $logger;
	private PlaceholderRegistry $placeholder_registry;

	public function __construct( Settings $settings, Logger $logger, PlaceholderRegistry $placeholder_registry ) {
		$this->settings             = $settings;
		$this->logger               = $logger;
		$this->placeholder_registry = $placeholder_registry;
	}

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wbps_clear_logs', array( $this, 'clear_logs' ) );
	}

	public function add_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Woo Bale Product Sender', 'woo-bale-product-sender' ),
			__( 'Bale Sender', 'woo-bale-product-sender' ),
			'manage_woocommerce',
			'woo-bale-product-sender',
			array( $this, 'render' )
		);
	}

	public function register_settings(): void {
		register_setting(
			'wbps_settings_group',
			Settings::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->settings, 'sanitize' ),
				'default'           => $this->settings->defaults(),
			)
		);
	}

	public function enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'woo-bale-product-sender' ) ) {
			return;
		}

		wp_enqueue_style( 'wbps-admin', WBPS_URL . 'assets/css/admin.css', array(), WBPS_VERSION );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Bale sender settings.', 'woo-bale-product-sender' ) );
		}

		View::render(
			'admin/settings-page',
			array(
				'settings'      => $this->settings->all(),
				'placeholders'  => $this->settings->placeholders(),
				'source_labels' => $this->placeholder_registry->source_labels(),
				'logs'          => $this->logger->all(),
			)
		);
	}

	public function clear_logs(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to clear logs.', 'woo-bale-product-sender' ) );
		}

		check_admin_referer( 'wbps_clear_logs' );
		$this->logger->clear();

		wp_safe_redirect( add_query_arg( array( 'page' => 'woo-bale-product-sender', 'logs-cleared' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
