<?php
/**
 * Discount eligibility checks.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

use WC_Product;
use WC_Product_Variable;

final class ProductEligibility {
	public function is_discounted( WC_Product $product ): bool {
		if ( $product instanceof WC_Product_Variable ) {
			foreach ( $product->get_children() as $variation_id ) {
				$variation = wc_get_product( $variation_id );

				if ( $variation instanceof WC_Product && $this->has_positive_sale_price( $variation ) ) {
					return true;
				}
			}

			return false;
		}

		return $this->has_positive_sale_price( $product );
	}

	private function has_positive_sale_price( WC_Product $product ): bool {
		return (float) $product->get_sale_price() > 0;
	}
}
