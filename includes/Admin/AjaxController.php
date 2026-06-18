<?php
/**
 * Product sender AJAX actions.
 *
 * @package WooBaleProductSender\Admin
 */

declare(strict_types=1);

namespace WooBaleProductSender\Admin;

use WooBaleProductSender\Contracts\MessageProviderInterface;
use WooBaleProductSender\Logger;
use WooBaleProductSender\MessageBuilder;
use WooBaleProductSender\ProductEligibility;
use WooBaleProductSender\Settings;

final class AjaxController {
	private Settings $settings;
	private Logger $logger;
	private MessageBuilder $message_builder;
	private ProductEligibility $eligibility;
	private MessageProviderInterface $provider;

	public function __construct( Settings $settings, Logger $logger, MessageBuilder $message_builder, ProductEligibility $eligibility, MessageProviderInterface $provider ) {
		$this->settings         = $settings;
		$this->logger           = $logger;
		$this->message_builder  = $message_builder;
		$this->eligibility      = $eligibility;
		$this->provider         = $provider;
	}

	public function hooks(): void {
		add_action( 'wp_ajax_wbps_preview_product', array( $this, 'preview_product' ) );
		add_action( 'wp_ajax_wbps_test_send', array( $this, 'test_send' ) );
		add_action( 'wp_ajax_wbps_send_product', array( $this, 'send_product' ) );
	}

	public function preview_product(): void {
		try {
			$product = $this->get_authorized_product();
			$message = $this->message_builder->build( $product );

			wp_send_json_success(
				array(
					'message' => __( 'Preview refreshed.', 'woo-bale-product-sender' ),
					'preview' => $message,
				)
			);
		} catch ( \Throwable $exception ) {
			$this->handle_ajax_exception( $exception );
		}
	}

	public function test_send(): void {
		try {
			$product = $this->get_authorized_product();

			if ( ! $this->eligibility->is_discounted( $product ) ) {
				wp_send_json_error( array( 'message' => __( 'Only products with a sale price greater than 0 can be sent.', 'woo-bale-product-sender' ) ), 400 );
			}

			$message = sprintf(
				/* translators: %s: product title. */
				__( 'Test message for: %s', 'woo-bale-product-sender' ),
				$product->get_name()
			) . "\n\n" . $this->message_builder->build( $product );

			$image_id = $product->get_image_id();
			$result   = $image_id ? $this->send_product_image( $image_id, $message, $product->get_id() ) : $this->provider->send_text( $message );

			$this->log_result( $product->get_id(), 'test', $result );
			$this->json_result( $result );
		} catch ( \Throwable $exception ) {
			$this->handle_ajax_exception( $exception );
		}
	}

	public function send_product(): void {
		try {
			$product = $this->get_authorized_product();

			if ( ! $this->eligibility->is_discounted( $product ) ) {
				wp_send_json_error( array( 'message' => __( 'Only products with a sale price greater than 0 can be sent.', 'woo-bale-product-sender' ) ), 400 );
			}

			$message  = $this->message_builder->build( $product );
			$image_id = $product->get_image_id();

			if ( $image_id ) {
				$result = $this->send_product_image( $image_id, $message, $product->get_id() );
			} else {
				$result = $this->provider->send_text( $message );
			}

			$this->log_result( $product->get_id(), 'send', $result );

			update_post_meta( $product->get_id(), '_wbps_last_sent_at', current_time( 'mysql' ) );
			update_post_meta( $product->get_id(), '_wbps_last_status', $result['success'] ? 'success' : 'failed' );
			update_post_meta( $product->get_id(), '_wbps_last_message', $message );

			$this->json_result( $result );
		} catch ( \Throwable $exception ) {
			$this->handle_ajax_exception( $exception );
		}
	}

	private function send_product_image( int $image_id, string $message, int $product_id ): array {
		$file_path = get_attached_file( $image_id );

		if ( is_string( $file_path ) && '' !== $file_path && is_readable( $file_path ) ) {
			$result = $this->provider->send_photo_file( $file_path, $message );

			if ( $result['success'] ) {
				return $result;
			}

			$this->logger->add( 'error', 'image upload failed: ' . $result['message'], $product_id );
		}

		$image_url = wp_get_attachment_image_url( $image_id, 'full' );

		if ( $image_url ) {
			$result = $this->provider->send_photo( $image_url, $message );

			if ( $result['success'] ) {
				return $result;
			}

			$this->logger->add( 'error', 'image url send failed: ' . $result['message'], $product_id, array( 'image_url' => $image_url ) );
		}

		$fallback = $this->provider->send_text( $message );

		if ( $fallback['success'] ) {
			return array(
				'success' => true,
				'message' => __( 'Image could not be sent, so the product was sent as a text message fallback.', 'woo-bale-product-sender' ),
			);
		}

		return $fallback;
	}

	private function get_authorized_product(): \WC_Product {
		check_ajax_referer( 'wbps_product_action', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

		if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to send this product.', 'woo-bale-product-sender' ) ), 403 );
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'woo-bale-product-sender' ) ), 404 );
		}

		return $product;
	}

	private function log_result( int $product_id, string $action, array $result ): void {
		$this->logger->add(
			$result['success'] ? 'info' : 'error',
			sprintf(
				'%s: %s',
				$action,
				$result['message']
			),
			$product_id
		);
	}

	private function json_result( array $result ): void {
		if ( $result['success'] ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		}

		wp_send_json_error( array( 'message' => $result['message'] ), 400 );
	}

	private function handle_ajax_exception( \Throwable $exception ): void {
		$this->logger->add( 'error', 'ajax exception: ' . $exception->getMessage() );

		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: %s: error message. */
					__( 'Server error while sending product: %s', 'woo-bale-product-sender' ),
					$exception->getMessage()
				),
			),
			500
		);
	}
}
