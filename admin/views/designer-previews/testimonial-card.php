<?php
/**
 * Designer Preview: Testimonial Card
 *
 * Shows a sample testimonial with user-configurable styling.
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

<div class="preview-card" style="max-width: 450px; position: relative; font-family: var(--tracksies-font-body, inherit);">
	<div style="font-size: 48px; position: absolute; top: 15px; right: 20px; color: var(--tracksies-color-primary, #3b82f6); opacity: 0.2;">
		<i class="fa-solid fa-quote-right"></i>
	</div>

	<div class="preview-stars" style="margin-bottom: 15px;">
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
		<i class="fa-solid fa-star"></i>
	</div>

	<p style="margin: 0 0 20px; font-size: 16px; line-height: 1.7; font-style: italic; color: var(--tracksies-color-text, #1f2937);">
		"<?php esc_html_e( 'Working with this team was an absolute pleasure. They understood our vision from day one and delivered beyond expectations. The attention to detail and professionalism throughout the project was remarkable.', 'trustie' ); ?>"
	</p>

	<div style="display: flex; align-items: center; gap: 12px;">
		<?php if ( $show_avatars ) : ?>
			<div class="preview-avatar" style="width: 50px; height: 50px; font-size: 16px;">
				SM
			</div>
		<?php endif; ?>
		<div>
			<div style="font-weight: 600; color: var(--tracksies-color-text, #1f2937); font-family: var(--tracksies-font-heading, inherit);">Sarah Mitchell</div>
			<div style="font-size: 13px; color: var(--tracksies-color-text-light, #6b7280);">
				<i class="fa-solid fa-building" style="margin-right: 4px;"></i>
				<?php esc_html_e( 'CEO, Mitchell & Co.', 'trustie' ); ?>
			</div>
		</div>
	</div>

	<div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid var(--tracksies-color-border, #e5e7eb); font-size: 12px; color: var(--tracksies-color-text-light, #6b7280);">
		<i class="fa-solid fa-quote-left" style="margin-right: 4px;"></i>
		<?php esc_html_e( 'Testimonial', 'trustie' ); ?>
	</div>
</div>
