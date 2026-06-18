<?php
/**
 * Main plugin container.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

use WooBaleProductSender\Admin\Admin;
use WooBaleProductSender\Admin\AjaxController;
use WooBaleProductSender\Admin\ProductMetaBox;
use WooBaleProductSender\Admin\SettingsPage;
use WooBaleProductSender\Providers\BaleProvider;

final class Plugin {
	private static ?self $instance = null;

	private Settings $settings;
	private Logger $logger;
	private PlaceholderRegistry $placeholder_registry;
	private MessageBuilder $message_builder;
	private ProductEligibility $eligibility;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public static function activate(): void {
		$settings = new Settings();
		$settings->ensure_defaults();

		if ( false === get_option( Logger::OPTION_NAME, false ) ) {
			add_option( Logger::OPTION_NAME, array(), '', false );
		}
	}

	private function __construct() {
		$this->settings             = new Settings();
		$this->logger               = new Logger();
		$this->placeholder_registry = new PlaceholderRegistry( $this->settings );
		$this->message_builder      = new MessageBuilder( $this->settings, $this->placeholder_registry );
		$this->eligibility          = new ProductEligibility();
	}

	public function boot(): void {
		$this->settings->ensure_defaults();

		$bale_provider = new BaleProvider( $this->settings );
		$settings_page = new SettingsPage( $this->settings, $this->logger, $this->placeholder_registry );
		$meta_box      = new ProductMetaBox( $this->settings, $this->message_builder, $this->eligibility );
		$ajax          = new AjaxController( $this->settings, $this->logger, $this->message_builder, $this->eligibility, $bale_provider );
		$admin         = new Admin( $settings_page, $meta_box, $ajax );

		$admin->hooks();
	}
}
