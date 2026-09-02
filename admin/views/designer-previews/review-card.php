<?php
/**
 * Designer Preview: Review Card
 *
 * Shows a sample product review with user-configurable styling.
 * Uses Brand Hub CSS variables for background, border, border-radius, and shadow.
 *
 * @package Trustie
 * @since 1.1.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

// Get settings for avatar display option.
$brand_hub     = Tracksies_Brand_Hub::get_instance();
$settings      = $brand_hub->get_settings();
$show_avatars  = $settings['ui_styles']['show_avatars'] ?? true;
?>

<div class="preview-card" style="max-width: 400px; font-family: var(--tracksies-font-body, inherit);">
	<div class="preview-stars" style="margin-bottom: 10px;">
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
	</div>

	<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
		<span style="color: var(--tracksies-color-review-verified, var(--tracksies-color-primary, #10b981)); font-size: 13px;">
			<i class="fa-solid fa-circle-check"></i> <?php esc_html_e( 'Verified Purchase', 'trustie' ); ?>
		</span>
		<span style="font-size: 13px; color: var(--tracksies-color-text-light, #6b7280);">
			<i class="fa-solid fa-bag-shopping" style="margin-right: 2px;"></i>
			<?php esc_html_e( 'Product Review', 'trustie' ); ?>
		</span>
	</div>

	<h4 style="margin: 0 0 8px; font-weight: 600; font-family: var(--tracksies-font-heading, inherit);">
		<?php esc_html_e( 'Absolutely love this product!', 'trustie' ); ?>
	</h4>
	<p style="margin: 0 0 15px; font-size: 14px; line-height: 1.6; color: var(--tracksies-color-text-light, #6b7280);">
		<?php esc_html_e( 'This exceeded all my expectations. The quality is outstanding and the customer service was excellent. Would definitely recommend to anyone looking for a reliable solution.', 'trustie' ); ?>
	</p>

	<div style="display: flex; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid var(--tracksies-color-border, #e5e7eb);">
		<div>
			<div style="font-weight: 600; font-size: 14px; color: var(--tracksies-color-text, #1f2937);">Jane D.</div>
			<div style="font-size: 12px; color: var(--tracksies-color-text-light, #6b7280);"><?php esc_html_e( '2 days ago', 'trustie' ); ?></div>
		</div>
		<span style="margin-left: auto; font-size: 13px; color: var(--tracksies-color-text-light, #6b7280);">
			<i class="fa-solid fa-thumbs-up" style="color: var(--tracksies-color-primary, #3b82f6); margin-right: 3px;"></i>
			<?php esc_html_e( '12 helpful', 'trustie' ); ?>
		</span>
	</div>
</div>
