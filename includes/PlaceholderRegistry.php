<?php
/**
 * Resolves placeholders from WooCommerce, attributes, taxonomies, ACF, and variations.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

use WC_Product;
use WC_Product_Variable;

final class PlaceholderRegistry {
	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Resolve all placeholders for a product.
	 *
	 * @return array<string,string>
	 */
	public function resolve_all( WC_Product $product ): array {
		$map      = $this->settings->get( 'placeholder_map', array() );
		$resolved = array();

		foreach ( $this->settings->placeholders() as $placeholder ) {
			$config                   = is_array( $map ) && isset( $map[ $placeholder ] ) && is_array( $map[ $placeholder ] ) ? $map[ $placeholder ] : array();
			$resolved[ $placeholder ] = $this->resolve( $product, (string) ( $config['source'] ?? '' ), (string) ( $config['key'] ?? '' ) );
		}

		return $resolved;
	}

	public function resolve( WC_Product $product, string $source, string $key ): string {
		return match ( $source ) {
			'product_field'   => $this->product_field( $product, $key ),
			'attribute'       => $this->attribute( $product, $key ),
			'taxonomy'        => $this->taxonomy( $product, $key ),
			'acf'             => $this->acf( $product, $key ),
			'variation_field' => $this->variation_field( $product, $key ),
			default           => '',
		};
	}

	/**
	 * @return array<string,string>
	 */
	public function source_labels(): array {
		return array(
			'product_field'   => __( 'WooCommerce product field', 'woo-bale-product-sender' ),
			'attribute'       => __( 'WooCommerce attribute', 'woo-bale-product-sender' ),
			'taxonomy'        => __( 'WooCommerce taxonomy', 'woo-bale-product-sender' ),
			'acf'             => __( 'ACF field', 'woo-bale-product-sender' ),
			'variation_field' => __( 'Variation field', 'woo-bale-product-sender' ),
		);
	}

	private function product_field( WC_Product $product, string $key ): string {
		$value = match ( $key ) {
			'name'          => $product->get_name(),
			'sku'           => $product->get_sku(),
			'regular_price' => $this->price( $this->best_regular_price( $product ) ),
			'sale_price'    => $this->price( $this->best_sale_price( $product ) ),
			'permalink'     => get_permalink( $product->get_id() ),
			'short_description' => wp_strip_all_tags( $product->get_short_description() ),
			default         => '',
		};

		return is_string( $value ) ? $value : '';
	}

	private function attribute( WC_Product $product, string $key ): string {
		$value = $product->get_attribute( $key );

		if ( '' !== $value ) {
			return wp_strip_all_tags( $value );
		}

		$variation = $this->first_discounted_variation( $product );

		if ( ! $variation ) {
			return '';
		}

		$attributes = $variation->get_attributes();
		$clean_key  = str_replace( 'pa_', '', $key );

		$value = isset( $attributes[ $key ] ) ? (string) $attributes[ $key ] : (string) ( $attributes[ $clean_key ] ?? '' );

		if ( taxonomy_exists( $key ) && '' !== $value ) {
			$term = get_term_by( 'slug', $value, $key );

			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
		}

		return $value;
	}

	private function taxonomy( WC_Product $product, string $key ): string {
		if ( ! taxonomy_exists( $key ) ) {
			return '';
		}

		$terms = get_the_terms( $product->get_id(), $key );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}

		return implode( '، ', wp_list_pluck( $terms, 'name' ) );
	}

	private function acf( WC_Product $product, string $key ): string {
		if ( '' === $key || ! function_exists( 'get_field' ) ) {
			return '';
		}

		$value = get_field( $key, $product->get_id() );

		if ( empty( $value ) ) {
			$variation = $this->first_discounted_variation( $product );
			$value     = $variation ? get_field( $key, $variation->get_id() ) : '';
		}

		return $this->stringify( $value );
	}

	private function variation_field( WC_Product $product, string $key ): string {
		$variation = $this->first_discounted_variation( $product );

		if ( ! $variation ) {
			return '';
		}

		return $this->product_field( $variation, $key );
	}

	private function first_discounted_variation( WC_Product $product ): ?WC_Product {
		if ( ! $product instanceof WC_Product_Variable ) {
			return null;
		}

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( $variation instanceof WC_Product && (float) $variation->get_sale_price() > 0 ) {
				return $variation;
			}
		}

		return null;
	}

	private function best_sale_price( WC_Product $product ): string {
		if ( ! $product instanceof WC_Product_Variable ) {
			return (string) $product->get_sale_price();
		}

		$prices = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( $variation instanceof WC_Product && (float) $variation->get_sale_price() > 0 ) {
				$prices[] = (float) $variation->get_sale_price();
			}
		}

		return empty( $prices ) ? '' : (string) min( $prices );
	}

	private function best_regular_price( WC_Product $product ): string {
		if ( ! $product instanceof WC_Product_Variable ) {
			return (string) $product->get_regular_price();
		}

		$prices = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( $variation instanceof WC_Product && (float) $variation->get_sale_price() > 0 && (float) $variation->get_regular_price() > 0 ) {
				$prices[] = (float) $variation->get_regular_price();
			}
		}

		return empty( $prices ) ? '' : (string) min( $prices );
	}

	private function price( string $raw_price ): string {
		if ( '' === $raw_price ) {
			return '';
		}

		return wp_strip_all_tags( wc_price( (float) $raw_price ) );
	}

	private function stringify( mixed $value ): string {
		if ( is_scalar( $value ) ) {
			return wp_strip_all_tags( (string) $value );
		}

		if ( is_array( $value ) ) {
			return wp_strip_all_tags( implode( '، ', array_map( array( $this, 'stringify' ), $value ) ) );
		}

		return '';
	}
}
