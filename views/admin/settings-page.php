<?php
/**
 * Settings page view.
 *
 * @package WooBaleProductSender
 *
 * @var array<string,mixed> $settings
 * @var string[]           $placeholders
 * @var array<string,string> $source_labels
 * @var array<int,array<string,mixed>> $logs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap wbps-admin-page" dir="rtl">
	<h1><?php esc_html_e( 'Woo Bale Product Sender', 'woo-bale-product-sender' ); ?></h1>

	<?php settings_errors( \WooBaleProductSender\Settings::OPTION_NAME ); ?>

	<?php if ( isset( $_GET['logs-cleared'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Logs cleared.', 'woo-bale-product-sender' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="options.php" class="wbps-settings-form">
		<?php settings_fields( 'wbps_settings_group' ); ?>

		<section class="wbps-section">
			<h2><?php esc_html_e( 'Bale Bot Settings', 'woo-bale-product-sender' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="wbps-bot-token"><?php esc_html_e( 'Bale bot token', 'woo-bale-product-sender' ); ?></label>
					</th>
					<td>
						<input
							type="password"
							id="wbps-bot-token"
							name="<?php echo esc_attr( \WooBaleProductSender\Settings::OPTION_NAME ); ?>[bot_token]"
							value="<?php echo esc_attr( (string) $settings['bot_token'] ); ?>"
							class="regular-text"
							autocomplete="off"
						/>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="wbps-channel-chat-id"><?php esc_html_e( 'Bale channel chat ID', 'woo-bale-product-sender' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="wbps-channel-chat-id"
							name="<?php echo esc_attr( \WooBaleProductSender\Settings::OPTION_NAME ); ?>[channel_chat_id]"
							value="<?php echo esc_attr( (string) $settings['channel_chat_id'] ); ?>"
							class="regular-text"
							dir="ltr"
						/>
					</td>
				</tr>
			</table>
		</section>

		<section class="wbps-section">
			<h2><?php esc_html_e( 'Default Message Template', 'woo-bale-product-sender' ); ?></h2>
			<textarea
				name="<?php echo esc_attr( \WooBaleProductSender\Settings::OPTION_NAME ); ?>[message_template]"
				rows="12"
				class="large-text code wbps-template"
				dir="rtl"
			><?php echo esc_textarea( (string) $settings['message_template'] ); ?></textarea>

			<div class="wbps-placeholder-list" dir="ltr">
				<?php foreach ( $placeholders as $placeholder ) : ?>
					<code>{<?php echo esc_html( $placeholder ); ?>}</code>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="wbps-section">
			<h2><?php esc_html_e( 'Placeholder Field Mapping', 'woo-bale-product-sender' ); ?></h2>
			<table class="widefat striped wbps-map-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Placeholder', 'woo-bale-product-sender' ); ?></th>
						<th><?php esc_html_e( 'Source', 'woo-bale-product-sender' ); ?></th>
						<th><?php esc_html_e( 'Field / taxonomy / attribute key', 'woo-bale-product-sender' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $placeholders as $placeholder ) : ?>
						<?php
						$row = isset( $settings['placeholder_map'][ $placeholder ] ) && is_array( $settings['placeholder_map'][ $placeholder ] )
							? $settings['placeholder_map'][ $placeholder ]
							: array( 'source' => '', 'key' => '' );
						?>
						<tr>
							<td><code>{<?php echo esc_html( $placeholder ); ?>}</code></td>
							<td>
								<select name="<?php echo esc_attr( \WooBaleProductSender\Settings::OPTION_NAME ); ?>[placeholder_map][<?php echo esc_attr( $placeholder ); ?>][source]">
									<?php foreach ( $source_labels as $source => $label ) : ?>
										<option value="<?php echo esc_attr( $source ); ?>" <?php selected( (string) $row['source'], $source ); ?>>
											<?php echo esc_html( $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<input
									type="text"
									name="<?php echo esc_attr( \WooBaleProductSender\Settings::OPTION_NAME ); ?>[placeholder_map][<?php echo esc_attr( $placeholder ); ?>][key]"
									value="<?php echo esc_attr( (string) $row['key'] ); ?>"
									class="regular-text"
									dir="ltr"
								/>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>

		<?php submit_button( __( 'Save settings', 'woo-bale-product-sender' ) ); ?>
	</form>

	<section class="wbps-section wbps-logs">
		<div class="wbps-section-heading">
			<h2><?php esc_html_e( 'Send Logs', 'woo-bale-product-sender' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'wbps_clear_logs' ); ?>
				<input type="hidden" name="action" value="wbps_clear_logs" />
				<?php submit_button( __( 'Clear logs', 'woo-bale-product-sender' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Time', 'woo-bale-product-sender' ); ?></th>
					<th><?php esc_html_e( 'Level', 'woo-bale-product-sender' ); ?></th>
					<th><?php esc_html_e( 'Product', 'woo-bale-product-sender' ); ?></th>
					<th><?php esc_html_e( 'Message', 'woo-bale-product-sender' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="4"><?php esc_html_e( 'No logs yet.', 'woo-bale-product-sender' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $log['time'] ?? '' ) ); ?></td>
							<td><span class="wbps-log-level wbps-log-level-<?php echo esc_attr( (string) ( $log['level'] ?? 'info' ) ); ?>"><?php echo esc_html( (string) ( $log['level'] ?? 'info' ) ); ?></span></td>
							<td>
								<?php if ( ! empty( $log['product_id'] ) ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( absint( $log['product_id'] ) ) ); ?>">
										#<?php echo esc_html( (string) absint( $log['product_id'] ) ); ?>
									</a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( (string) ( $log['message'] ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</section>
</div>
