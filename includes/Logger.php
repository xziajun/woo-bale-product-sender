<?php
/**
 * Lightweight option-backed logger.
 *
 * @package WooBaleProductSender
 */

declare(strict_types=1);

namespace WooBaleProductSender;

final class Logger {
	public const OPTION_NAME = 'wbps_logs';
	private const MAX_LOGS   = 100;

	public function add( string $level, string $message, int $product_id = 0, array $context = array() ): void {
		$logs = $this->all();

		array_unshift(
			$logs,
			array(
				'time'       => current_time( 'mysql' ),
				'level'      => sanitize_key( $level ),
				'message'    => sanitize_text_field( $message ),
				'product_id' => absint( $product_id ),
				'context'    => array_map( 'sanitize_text_field', array_map( 'strval', $context ) ),
			)
		);

		update_option( self::OPTION_NAME, array_slice( $logs, 0, self::MAX_LOGS ), false );
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public function all(): array {
		$logs = get_option( self::OPTION_NAME, array() );

		return is_array( $logs ) ? $logs : array();
	}

	public function clear(): void {
		update_option( self::OPTION_NAME, array(), false );
	}
}
