<?php
/**
 * Designer Preview: Typography
 *
 * Shows both Frontend (theme) and Document/Email (system) fonts.
 *
 * @package Tracksies_HQ
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

$brand_hub = Tracksies_Brand_Hub::get_instance();
$settings  = $brand_hub->get_settings();

// Document fonts (user-selected system fonts).
$doc_body = esc_attr( $settings['fonts']['body'] ?? 'Arial, Helvetica, sans-serif' );
$doc_heading = esc_attr( $settings['fonts']['heading'] ?? 'Arial, Helvetica, sans-serif' );
?>

<div style="max-width: 550px;">
	<!-- Frontend Typography Section -->
	<div style="margin-bottom: 30px;">
		<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
			<i class="fa-solid fa-globe" style="color: var(--tracksies-color-primary);"></i>
			<h4 style="margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light);">
				<?php esc_html_e( 'Frontend Typography', 'trustie' ); ?>
			</h4>
		</div>
		<p style="margin: 0 0 12px; font-size: 12px; color: var(--tracksies-color-text-light);">
			<?php esc_html_e( 'Used for review cards, widgets, and other frontend elements.', 'trustie' ); ?>
		</p>

		<div style="background: #d1fae5; color: #065f46; padding: 6px 10px; margin-bottom: 12px; border-radius: 4px; font-size: 11px;">
			<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
			<?php esc_html_e( 'Uses your theme\'s fonts automatically', 'trustie' ); ?>
		</div>

		<div style="font-family: inherit; padding: 16px; background: var(--tracksies-color-surface); border: 1px solid var(--tracksies-color-border); border-radius: 6px;">
			<h3 style="font-family: inherit; margin: 0 0 8px; font-size: 1.25em;">Sample Heading</h3>
			<p style="margin: 0; line-height: 1.5; font-size: 14px;">
				This is how your frontend content will appear to customers.
			</p>
			<div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--tracksies-color-border); font-size: 10px; color: var(--tracksies-color-text-light);">
				<?php esc_html_e( 'Inherited from your active theme', 'trustie' ); ?>
			</div>
		</div>
	</div>

	<!-- Document/Email Typography Section -->
	<div>
		<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
			<i class="fa-solid fa-file-pdf" style="color: var(--tracksies-color-primary);"></i>
			<h4 style="margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tracksies-color-text-light);">
				<?php esc_html_e( 'Document & Email Typography', 'trustie' ); ?>
			</h4>
		</div>
		<p style="margin: 0 0 12px; font-size: 12px; color: var(--tracksies-color-text-light);">
			<?php esc_html_e( 'Used for invoices, packing slips, and transactional emails.', 'trustie' ); ?>
		</p>

		<div style="background: #eff6ff; color: #1e40af; padding: 6px 10px; margin-bottom: 12px; border-radius: 4px; font-size: 11px;">
			<i class="fa-solid fa-shield-check"></i>
			<?php esc_html_e( 'System-safe fonts for reliable rendering', 'trustie' ); ?>
		</div>

		<div style="font-family: <?php echo esc_attr( $doc_body ); ?>; padding: 16px; background: var(--tracksies-color-surface); border: 1px solid var(--tracksies-color-border); border-radius: 6px;">
			<h3 style="font-family: <?php echo esc_attr( $doc_heading ); ?>; margin: 0 0 8px; font-size: 1.25em;">Invoice #12345</h3>
			<p style="margin: 0; line-height: 1.5; font-size: 14px;">
				This is how your documents and emails will appear.
			</p>
			<div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--tracksies-color-border); font-size: 10px; color: var(--tracksies-color-text-light);">
				<?php
				// Extract just the first font name for display.
				$doc_heading_display = explode( ',', $doc_heading )[0];
				$doc_heading_display = trim( str_replace( array( '"', "'" ), '', $doc_heading_display ) );
				$doc_body_display = explode( ',', $doc_body )[0];
				$doc_body_display = trim( str_replace( array( '"', "'" ), '', $doc_body_display ) );
				?>
				<strong>H:</strong> <?php echo esc_html( $doc_heading_display ); ?> |
				<strong>B:</strong> <?php echo esc_html( $doc_body_display ); ?>
			</div>
		</div>
	</div>
</div>
