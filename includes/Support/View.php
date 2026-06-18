<?php
/**
 * Tiny view renderer.
 *
 * @package WooBaleProductSender\Support
 */

declare(strict_types=1);

namespace WooBaleProductSender\Support;

final class View {
	public static function render( string $view, array $data = array() ): void {
		$file = WBPS_PATH . 'views/' . ltrim( $view, '/' ) . '.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		extract( $data, EXTR_SKIP );
		include $file;
	}
}
