<?php
/**
 * Designer Tab: Interface
 *
 * UI styles: shadows, animations, border radius.
 *
 * @package Trustie_Pro
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub = Tracksies_Brand_Hub::get_instance();
$settings  = $brand_hub->get_settings();
?>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-sliders"></i> <?php esc_html_e( 'UI Style', 'trustie' ); ?></h2>

	<table class="form-table">
		<tr>
			<th><label for="border_radius"><?php esc_html_e( 'Border Radius', 'trustie' ); ?></label></th>
			<td>
				<select id="border_radius" name="brand_hub[ui_styles][border_radius]">
					<option value="none" <?php selected( $settings['ui_styles']['border_radius'], 'none' ); ?>><?php esc_html_e( 'Square (0px)', 'trustie' ); ?></option>
					<option value="subtle" <?php selected( $settings['ui_styles']['border_radius'], 'subtle' ); ?>><?php esc_html_e( 'Subtle (4px)', 'trustie' ); ?></option>
					<option value="medium" <?php selected( $settings['ui_styles']['border_radius'], 'medium' ); ?>><?php esc_html_e( 'Medium (8px)', 'trustie' ); ?></option>
					<option value="rounded" <?php selected( $settings['ui_styles']['border_radius'], 'rounded' ); ?>><?php esc_html_e( 'Rounded (16px)', 'trustie' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'Corner rounding for cards and buttons.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="shadows"><?php esc_html_e( 'Drop Shadows', 'trustie' ); ?></label></th>
			<td>
				<select id="shadows" name="brand_hub[ui_styles][shadows]">
					<option value="none" <?php selected( $settings['ui_styles']['shadows'], 'none' ); ?>><?php esc_html_e( 'None (flat look)', 'trustie' ); ?></option>
					<option value="subtle" <?php selected( $settings['ui_styles']['shadows'], 'subtle' ); ?>><?php esc_html_e( 'Subtle (hover only)', 'trustie' ); ?></option>
					<option value="visible" <?php selected( $settings['ui_styles']['shadows'], 'visible' ); ?>><?php esc_html_e( 'Visible (always on)', 'trustie' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Animations', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="checkbox" name="brand_hub[ui_styles][animations]" value="1"
					       <?php checked( ! empty( $settings['ui_styles']['animations'] ) ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Enable hover animations and transitions', 'trustie' ); ?></span>
			</td>
		</tr>
	</table>
</div>

