<?php
/**
 * Product metabox view.
 *
 * @package WooBaleProductSender
 *
 * @var WP_Post    $post
 * @var WC_Product $product
 * @var bool       $is_discounted
 * @var string     $preview
 * @var string     $last_sent
 * @var string     $last_status
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wbps-metabox" dir="rtl" data-product-id="<?php echo esc_attr( (string) $post->ID ); ?>">
	<?php wp_nonce_field( 'wbps_product_metabox', 'wbps_product_metabox_nonce' ); ?>

	<?php if ( ! $is_discounted ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'This product cannot be sent until it has a sale price greater than 0.', 'woo-bale-product-sender' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="wbps-meta">
		<p>
			<strong><?php esc_html_e( 'Last status:', 'woo-bale-product-sender' ); ?></strong>
			<?php echo $last_status ? esc_html( $last_status ) : esc_html__( 'Never sent', 'woo-bale-product-sender' ); ?>
		</p>
		<?php if ( $last_sent ) : ?>
			<p>
				<strong><?php esc_html_e( 'Last sent:', 'woo-bale-product-sender' ); ?></strong>
				<?php echo esc_html( $last_sent ); ?>
			</p>
		<?php endif; ?>
	</div>

	<label for="wbps-preview-<?php echo esc_attr( (string) $post->ID ); ?>" class="wbps-preview-label">
		<?php esc_html_e( 'Bale message preview', 'woo-bale-product-sender' ); ?>
	</label>
	<textarea id="wbps-preview-<?php echo esc_attr( (string) $post->ID ); ?>" class="widefat wbps-preview" rows="10" readonly><?php echo esc_textarea( $preview ); ?></textarea>

	<div class="wbps-actions">
		<button type="button" class="button wbps-action" data-action="wbps_preview_product">
			<?php esc_html_e( 'Preview', 'woo-bale-product-sender' ); ?>
		</button>
		<button type="button" class="button wbps-action" data-action="wbps_test_send" <?php disabled( ! $is_discounted ); ?> <?php echo $is_discounted ? '' : 'data-disabled="1"'; ?>>
			<?php esc_html_e( 'Test send', 'woo-bale-product-sender' ); ?>
		</button>
		<button type="button" class="button button-primary wbps-action" data-action="wbps_send_product" <?php disabled( ! $is_discounted ); ?> <?php echo $is_discounted ? '' : 'data-disabled="1"'; ?>>
			<?php esc_html_e( 'Send product', 'woo-bale-product-sender' ); ?>
		</button>
	</div>

	<div class="wbps-result" role="status" aria-live="polite"></div>
</div>
