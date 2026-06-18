<?php
/**
 * Bale Bot API provider.
 *
 * @package WooBaleProductSender\Providers
 */

declare(strict_types=1);

namespace WooBaleProductSender\Providers;

use WooBaleProductSender\Contracts\MessageProviderInterface;
use WooBaleProductSender\Settings;

final class BaleProvider implements MessageProviderInterface {
	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function is_configured(): bool {
		return '' !== $this->token() && '' !== $this->chat_id();
	}

	public function send_text( string $message ): array {
		return $this->request(
			'sendMessage',
			array(
				'chat_id' => $this->chat_id(),
				'text'    => $message,
			)
		);
	}

	public function send_photo( string $image_url, string $caption ): array {
		return $this->request(
			'sendPhoto',
			array(
				'chat_id' => $this->chat_id(),
				'photo'   => esc_url_raw( $image_url ),
				'caption' => $caption,
			)
		);
	}

	public function send_photo_file( string $file_path, string $caption ): array {
		if ( ! is_readable( $file_path ) ) {
			return array(
				'success' => false,
				'message' => __( 'Featured image file is not readable on the server.', 'woo-bale-product-sender' ),
			);
		}

		$file_type = wp_check_filetype( wp_basename( $file_path ) );
		$mime_type = $file_type['type'] ?: 'application/octet-stream';

		if ( 0 !== strpos( $mime_type, 'image/' ) ) {
			return array(
				'success' => false,
				'message' => __( 'Featured image is not a supported image file.', 'woo-bale-product-sender' ),
			);
		}

		return $this->multipart_request(
			'sendPhoto',
			array(
				'chat_id' => $this->chat_id(),
				'caption' => $caption,
			),
			'photo',
			$file_path,
			$mime_type
		);
	}

	private function request( string $method, array $body ): array {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'message' => __( 'Bale bot token or channel chat ID is missing.', 'woo-bale-product-sender' ),
			);
		}

		$response = wp_remote_post(
			sprintf( 'https://tapi.bale.ai/bot%s/%s', $this->token(), $method ),
			array(
				'timeout' => 20,
				'body'    => $body,
			)
		);

		return $this->parse_response( $response );
	}

	private function multipart_request( string $method, array $fields, string $file_field, string $file_path, string $mime_type ): array {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'message' => __( 'Bale bot token or channel chat ID is missing.', 'woo-bale-product-sender' ),
			);
		}

		$boundary = 'wbps-' . wp_generate_password( 24, false, false );
		$body     = '';

		foreach ( $fields as $name => $value ) {
			$body .= '--' . $boundary . "\r\n";
			$body .= 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n";
			$body .= (string) $value . "\r\n";
		}

		$file_contents = file_get_contents( $file_path );

		if ( false === $file_contents ) {
			return array(
				'success' => false,
				'message' => __( 'Featured image file could not be loaded from the server.', 'woo-bale-product-sender' ),
			);
		}

		$body .= '--' . $boundary . "\r\n";
		$body .= 'Content-Disposition: form-data; name="' . $file_field . '"; filename="' . wp_basename( $file_path ) . '"' . "\r\n";
		$body .= 'Content-Type: ' . $mime_type . "\r\n\r\n";
		$body .= $file_contents . "\r\n";
		$body .= '--' . $boundary . "--\r\n";

		$response = wp_remote_post(
			sprintf( 'https://tapi.bale.ai/bot%s/%s', $this->token(), $method ),
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
				),
				'body'    => $body,
			)
		);

		return $this->parse_response( $response );
	}

	private function parse_response( mixed $response ): array {
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		$body   = is_array( $body ) ? $body : array();

		if ( $status < 200 || $status >= 300 || empty( $body['ok'] ) ) {
			return array(
				'success'  => false,
				'message'  => isset( $body['description'] ) ? (string) $body['description'] : __( 'Bale API request failed.', 'woo-bale-product-sender' ),
				'response' => $body,
			);
		}

		return array(
			'success'  => true,
			'message'  => __( 'Message sent successfully.', 'woo-bale-product-sender' ),
			'response' => $body,
		);
	}

	private function token(): string {
		return (string) $this->settings->get( 'bot_token', '' );
	}

	private function chat_id(): string {
		return (string) $this->settings->get( 'channel_chat_id', '' );
	}
}
