<?php
/**
 * Builds outgoing channel messages.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

use WC_Product;

final class MessageBuilder {
	private Settings $settings;
	private PlaceholderRegistry $placeholder_registry;

	public function __construct( Settings $settings, PlaceholderRegistry $placeholder_registry ) {
		$this->settings             = $settings;
		$this->placeholder_registry = $placeholder_registry;
	}

	public function build( WC_Product $product ): string {
		$template = (string) $this->settings->get( 'message_template', '' );
		$values   = $this->placeholder_registry->resolve_all( $product );

		foreach ( $values as $key => $value ) {
			$template = str_replace( '{' . $key . '}', $value, $template );
		}

		return trim( html_entity_decode( wp_strip_all_tags( $template ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
	}
}
