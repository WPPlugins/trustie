<?php
/**
 * Designer Tab: Branding
 *
 * Logo, business info, and fonts settings.
 *
 * @package Trustie
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

$brand_hub = Tracksies_Brand_Hub::get_instance();
$settings  = $brand_hub->get_settings();
?>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-image"></i> <?php esc_html_e( 'Logo', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Your logo appears in emails, documents, and branded elements.', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><label for="logo_primary"><?php esc_html_e( 'Primary Logo', 'trustie' ); ?></label></th>
			<td>
				<div class="tracksies-logo-upload" data-logo-key="primary">
					<div class="logo-preview">
						<?php if ( ! empty( $settings['logos']['primary']['url'] ) ) : ?>
							<img src="<?php echo esc_url( $settings['logos']['primary']['url'] ); ?>" alt="Logo" />
						<?php else : ?>
							<span class="no-logo"><?php esc_html_e( 'No logo selected', 'trustie' ); ?></span>
						<?php endif; ?>
					</div>
					<input type="hidden" name="brand_hub[logos][primary][url]"
					       value="<?php echo esc_attr( $settings['logos']['primary']['url'] ?? '' ); ?>"
					       class="logo-url-input" />
					<button type="button" class="button upload-logo-btn">
						<i class="fa-solid fa-upload"></i>
						<?php esc_html_e( 'Upload Logo', 'trustie' ); ?>
					</button>
					<button type="button" class="button remove-logo-btn" <?php echo empty( $settings['logos']['primary']['url'] ) ? 'style="display:none;"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded style string. ?>>
						<i class="fa-solid fa-times"></i>
						<?php esc_html_e( 'Remove', 'trustie' ); ?>
					</button>
				</div>
			</td>
		</tr>
		<tr>
			<th><label for="logo_width"><?php esc_html_e( 'Logo Width', 'trustie' ); ?></label></th>
			<td>
				<input type="number" id="logo_width" name="brand_hub[logos][primary][width]"
				       value="<?php echo esc_attr( $settings['logos']['primary']['width'] ?? 200 ); ?>"
				       min="50" max="400" class="small-text" /> px
				<p class="description"><?php esc_html_e( 'Maximum width for logo in emails and documents.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="logo_position"><?php esc_html_e( 'Logo Position', 'trustie' ); ?></label></th>
			<td>
				<select id="logo_position" name="brand_hub[logo_position]">
					<option value="left" <?php selected( $settings['logo_position'] ?? 'left', 'left' ); ?>><?php esc_html_e( 'Left', 'trustie' ); ?></option>
					<option value="center" <?php selected( $settings['logo_position'] ?? 'left', 'center' ); ?>><?php esc_html_e( 'Center', 'trustie' ); ?></option>
					<option value="right" <?php selected( $settings['logo_position'] ?? 'left', 'right' ); ?>><?php esc_html_e( 'Right', 'trustie' ); ?></option>
				</select>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-building"></i> <?php esc_html_e( 'Business Info', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Used in emails, documents, and structured data.', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><label for="business_name"><?php esc_html_e( 'Business Name', 'trustie' ); ?></label></th>
			<td>
				<input type="text" id="business_name" name="brand_hub[business][name]"
				       value="<?php echo esc_attr( $settings['business']['name'] ?? get_bloginfo( 'name' ) ); ?>"
				       class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="business_tagline"><?php esc_html_e( 'Tagline', 'trustie' ); ?></label></th>
			<td>
				<input type="text" id="business_tagline" name="brand_hub[business][tagline]"
				       value="<?php echo esc_attr( $settings['business']['tagline'] ?? get_bloginfo( 'description' ) ); ?>"
				       class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="business_email"><?php esc_html_e( 'Email', 'trustie' ); ?></label></th>
			<td>
				<input type="email" id="business_email" name="brand_hub[business][email]"
				       value="<?php echo esc_attr( $settings['business']['email'] ?? get_option( 'admin_email' ) ); ?>"
				       class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="business_phone"><?php esc_html_e( 'Phone', 'trustie' ); ?></label></th>
			<td>
				<input type="text" id="business_phone" name="brand_hub[business][phone]"
				       value="<?php echo esc_attr( $settings['business']['phone'] ?? '' ); ?>"
				       class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="business_address"><?php esc_html_e( 'Address', 'trustie' ); ?></label></th>
			<td>
				<textarea id="business_address" name="brand_hub[business][address]" rows="3" class="large-text"><?php echo esc_textarea( $settings['business']['address'] ?? '' ); ?></textarea>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-globe"></i> <?php esc_html_e( 'Frontend Typography', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Your theme\'s fonts are detected automatically. Set overrides below if auto-detection gets it wrong.', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><label for="font_override_body"><?php esc_html_e( 'Body Font Override', 'trustie' ); ?></label></th>
			<td>
				<input type="text" id="font_override_body" name="brand_hub[fonts][override_body]"
				       value="<?php echo esc_attr( $settings['fonts']['override_body'] ?? '' ); ?>"
				       placeholder="<?php esc_attr_e( 'e.g. DM Sans', 'trustie' ); ?>"
				       class="regular-text" />
				<p class="description"><?php esc_html_e( 'Leave blank to use auto-detected theme font.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="font_override_heading"><?php esc_html_e( 'Heading Font Override', 'trustie' ); ?></label></th>
			<td>
				<input type="text" id="font_override_heading" name="brand_hub[fonts][override_heading]"
				       value="<?php echo esc_attr( $settings['fonts']['override_heading'] ?? '' ); ?>"
				       placeholder="<?php esc_attr_e( 'e.g. DM Sans', 'trustie' ); ?>"
				       class="regular-text" />
				<p class="description"><?php esc_html_e( 'Leave blank to use auto-detected theme font.', 'trustie' ); ?></p>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-envelope"></i> <?php esc_html_e( 'Email Typography', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Fonts for transactional emails like testimonial requests. These must be system-safe fonts that render reliably across all email clients.', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><label for="font_heading"><?php esc_html_e( 'Heading Font', 'trustie' ); ?></label></th>
			<td>
				<?php
				$fonts = array(
					'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif' => __( 'System Default', 'trustie' ),
					'Arial, Helvetica, sans-serif' => 'Arial',
					'Georgia, serif' => 'Georgia',
					'"Times New Roman", Times, serif' => 'Times New Roman',
					'Verdana, Geneva, sans-serif' => 'Verdana',
					'"Trebuchet MS", Helvetica, sans-serif' => 'Trebuchet MS',
					'"Courier New", Courier, monospace' => 'Courier New',
					'Tahoma, Geneva, sans-serif' => 'Tahoma',
					'"Lucida Sans", "Lucida Grande", sans-serif' => 'Lucida Sans',
				);
				?>
				<select id="font_heading" name="brand_hub[fonts][heading]">
					<?php foreach ( $fonts as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['fonts']['heading'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Used for headings in testimonial request emails.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="font_body"><?php esc_html_e( 'Body Font', 'trustie' ); ?></label></th>
			<td>
				<select id="font_body" name="brand_hub[fonts][body]">
					<?php foreach ( $fonts as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['fonts']['body'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Used for body text in testimonial request emails.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><label for="font_size_base"><?php esc_html_e( 'Base Font Size', 'trustie' ); ?></label></th>
			<td>
				<input type="number" id="font_size_base" name="brand_hub[font_sizes][base]"
				       value="<?php echo esc_attr( $settings['font_sizes']['base'] ?? 16 ); ?>"
				       min="12" max="24" class="small-text" /> px
			</td>
		</tr>
	</table>
</div>
