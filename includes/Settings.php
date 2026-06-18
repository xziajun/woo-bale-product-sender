<?php
/**
 * Settings storage and sanitization.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

final class Settings {
	public const OPTION_NAME = 'wbps_settings';

	/**
	 * Required placeholders exposed by the message builder.
	 *
	 * @return string[]
	 */
	public function placeholders(): array {
		return array(
			'product_title',
			'brand',
			'regular_price',
			'sale_price',
			'size',
			'foot_length_cm',
			'usage',
			'upper_material',
			'design_description',
			'sole_material',
			'insole_description',
			'product_url',
		);
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string,mixed>
	 */
	public function defaults(): array {
		return array(
			'bot_token'        => '',
			'channel_chat_id'  => '',
			'message_template' => implode(
				"\n",
				array(
					'{product_title}',
					'برند: {brand}',
					'قیمت قبل: {regular_price}',
					'قیمت تخفیف‌خورده: {sale_price}',
					'سایز: {size}',
					'طول پا: {foot_length_cm}',
					'کاربری: {usage}',
					'جنس رویه: {upper_material}',
					'توضیح طراحی: {design_description}',
					'جنس زیره: {sole_material}',
					'توضیح کفی: {insole_description}',
					'{product_url}',
				)
			),
			'placeholder_map'  => $this->default_placeholder_map(),
		);
	}

	/**
	 * Default placeholder data sources.
	 *
	 * @return array<string,array{source:string,key:string}>
	 */
	public function default_placeholder_map(): array {
		return array(
			'product_title'      => array( 'source' => 'product_field', 'key' => 'name' ),
			'brand'              => array( 'source' => 'taxonomy', 'key' => 'product_brand' ),
			'regular_price'      => array( 'source' => 'product_field', 'key' => 'regular_price' ),
			'sale_price'         => array( 'source' => 'product_field', 'key' => 'sale_price' ),
			'size'               => array( 'source' => 'attribute', 'key' => 'pa_size' ),
			'foot_length_cm'     => array( 'source' => 'acf', 'key' => 'foot_length_cm' ),
			'usage'              => array( 'source' => 'attribute', 'key' => 'pa_usage' ),
			'upper_material'     => array( 'source' => 'attribute', 'key' => 'pa_upper_material' ),
			'design_description' => array( 'source' => 'acf', 'key' => 'design_description' ),
			'sole_material'      => array( 'source' => 'attribute', 'key' => 'pa_sole_material' ),
			'insole_description' => array( 'source' => 'acf', 'key' => 'insole_description' ),
			'product_url'        => array( 'source' => 'product_field', 'key' => 'permalink' ),
		);
	}

	/**
	 * Return merged settings.
	 *
	 * @return array<string,mixed>
	 */
	public function all(): array {
		$saved = get_option( self::OPTION_NAME, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $this->defaults() );
	}

	public function get( string $key, mixed $default = null ): mixed {
		$settings = $this->all();

		return $settings[ $key ] ?? $default;
	}

	public function ensure_defaults(): void {
		if ( false === get_option( self::OPTION_NAME, false ) ) {
			add_option( self::OPTION_NAME, $this->defaults(), '', false );
		}
	}

	/**
	 * Sanitize Settings API payload.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public function sanitize( array $input ): array {
		$defaults = $this->defaults();
		$output   = array();

		$output['bot_token']        = isset( $input['bot_token'] ) ? sanitize_text_field( wp_unslash( (string) $input['bot_token'] ) ) : '';
		$output['channel_chat_id']  = isset( $input['channel_chat_id'] ) ? sanitize_text_field( wp_unslash( (string) $input['channel_chat_id'] ) ) : '';
		$output['message_template'] = isset( $input['message_template'] ) ? wp_kses_post( wp_unslash( (string) $input['message_template'] ) ) : $defaults['message_template'];
		$output['placeholder_map']  = array();

		$map = isset( $input['placeholder_map'] ) && is_array( $input['placeholder_map'] ) ? $input['placeholder_map'] : array();

		foreach ( $this->placeholders() as $placeholder ) {
			$row = isset( $map[ $placeholder ] ) && is_array( $map[ $placeholder ] ) ? $map[ $placeholder ] : array();
			$source = isset( $row['source'] ) ? sanitize_key( (string) wp_unslash( $row['source'] ) ) : $defaults['placeholder_map'][ $placeholder ]['source'];

			if ( ! in_array( $source, array( 'product_field', 'attribute', 'taxonomy', 'acf', 'variation_field' ), true ) ) {
				$source = $defaults['placeholder_map'][ $placeholder ]['source'];
			}

			$output['placeholder_map'][ $placeholder ] = array(
				'source' => $source,
				'key'    => isset( $row['key'] ) ? sanitize_text_field( wp_unslash( (string) $row['key'] ) ) : $defaults['placeholder_map'][ $placeholder ]['key'],
			);
		}

		add_settings_error(
			self::OPTION_NAME,
			'wbps_settings_saved',
			__( 'Woo Bale Product Sender settings saved.', 'woo-bale-product-sender' ),
			'updated'
		);

		return $output;
	}
}
