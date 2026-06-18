<?php
/**
 * Product editor metabox.
 *
 * @package WooBaleProductSender\Admin
 */

declare(strict_types=1);

namespace WooBaleProductSender\Admin;

use WooBaleProductSender\MessageBuilder;
use WooBaleProductSender\ProductEligibility;
use WooBaleProductSender\Settings;
use WooBaleProductSender\Support\View;

final class ProductMetaBox {
	private Settings $settings;
	private MessageBuilder $message_builder;
	private ProductEligibility $eligibility;

	public function __construct( Settings $settings, MessageBuilder $message_builder, ProductEligibility $eligibility ) {
		$this->settings         = $settings;
		$this->message_builder  = $message_builder;
		$this->eligibility      = $eligibility;
	}

	public function hooks(): void {
		add_action( 'add_meta_boxes_product', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_meta_box(): void {
		add_meta_box(
			'wbps_product_sender',
			__( 'Bale Product Sender', 'woo-bale-product-sender' ),
			array( $this, 'render' ),
			'product',
			'side',
			'high'
		);
	}

	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'wbps-admin', WBPS_URL . 'assets/css/admin.css', array(), WBPS_VERSION );
		wp_enqueue_script( 'wbps-admin', WBPS_URL . 'assets/js/admin.js', array(), WBPS_VERSION, true );
		wp_localize_script(
			'wbps-admin',
			'wbpsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wbps_product_action' ),
				'i18n'    => array(
					'sending' => __( 'Sending...', 'woo-bale-product-sender' ),
					'working' => __( 'Working...', 'woo-bale-product-sender' ),
					'error'   => __( 'Request failed. Please try again.', 'woo-bale-product-sender' ),
				),
			)
		);
	}

	public function render( \WP_Post $post ): void {
		$product = wc_get_product( $post->ID );

		if ( ! $product ) {
			return;
		}

		$is_discounted = $this->eligibility->is_discounted( $product );
		$preview       = $is_discounted ? $this->message_builder->build( $product ) : '';

		View::render(
			'admin/product-metabox',
			array(
				'post'          => $post,
				'product'       => $product,
				'is_discounted' => $is_discounted,
				'preview'       => $preview,
				'last_sent'     => get_post_meta( $post->ID, '_wbps_last_sent_at', true ),
				'last_status'   => get_post_meta( $post->ID, '_wbps_last_status', true ),
			)
		);
	}
}
