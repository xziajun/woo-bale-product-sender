<?php
/**
 * Message provider contract.
 *
 * @package WooBaleProductSender\Contracts
 */

declare(strict_types=1);

namespace WooBaleProductSender\Contracts;

interface MessageProviderInterface {
	/**
	 * Send a plain text message.
	 *
	 * @param string $message Message body.
	 * @return array{success:bool,message:string,response?:array<string,mixed>}
	 */
	public function send_text( string $message ): array;

	/**
	 * Send an image with caption.
	 *
	 * @param string $image_url Public image URL.
	 * @param string $caption Caption text.
	 * @return array{success:bool,message:string,response?:array<string,mixed>}
	 */
	public function send_photo( string $image_url, string $caption ): array;

	/**
	 * Upload a local image file with caption.
	 *
	 * @param string $file_path Absolute local image path.
	 * @param string $caption Caption text.
	 * @return array{success:bool,message:string,response?:array<string,mixed>}
	 */
	public function send_photo_file( string $file_path, string $caption ): array;

	/**
	 * Check if provider has enough settings to send.
	 */
	public function is_configured(): bool;
}
