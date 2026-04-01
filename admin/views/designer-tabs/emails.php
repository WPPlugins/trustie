<?php
/**
 * Designer Tab: Emails (Shared)
 *
 * Email-specific settings for footer text, social links, and layout.
 * Header/footer COLOURS are set in the Colours tab (Email/Document Colours).
 * Logo is set in the Branding tab.
 *
 * All fields save to Brand Hub so they're used by actual email rendering.
 *
 * @package Tracksies
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub      = Tracksies_Brand_Hub::get_instance();
$brand_settings = $brand_hub->get_settings();
?>

<div class="tracksies-info-card">
	<i class="fa-solid fa-palette"></i>
	<div>
		<strong><?php esc_html_e( 'Email Colours', 'trustie' ); ?></strong>
		<p><?php esc_html_e( 'Header, footer, and background colours for emails are set in the Colours tab under "Email / Document Colours".', 'trustie' ); ?></p>
	</div>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-heading"></i> <?php esc_html_e( 'Header & Footer', 'trustie' ); ?></h2>

	<table class="form-table">
		<tr>
			<th><?php esc_html_e( 'Show Header', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="hidden" name="header_enabled" value="0">
					<input type="checkbox" name="header_enabled" value="1"
					       <?php checked( $brand_settings['header_enabled'] ?? true ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Display branded header in emails', 'trustie' ); ?></span>
			</td>
		</tr>
		<tr>
			<th><label for="header_style"><?php esc_html_e( 'Header Style', 'trustie' ); ?></label></th>
			<td>
				<select id="header_style" name="header_style">
					<option value="standard" <?php selected( $brand_settings['header_style'] ?? 'standard', 'standard' ); ?>><?php esc_html_e( 'Standard (coloured background)', 'trustie' ); ?></option>
					<option value="banner" <?php selected( $brand_settings['header_style'] ?? 'standard', 'banner' ); ?>><?php esc_html_e( 'Banner (logo + tagline)', 'trustie' ); ?></option>
					<option value="minimal" <?php selected( $brand_settings['header_style'] ?? 'standard', 'minimal' ); ?>><?php esc_html_e( 'Minimal (white background)', 'trustie' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Show Footer', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="hidden" name="footer_enabled" value="0">
					<input type="checkbox" name="footer_enabled" value="1"
					       <?php checked( $brand_settings['footer_enabled'] ?? true ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Display branded footer in emails', 'trustie' ); ?></span>
			</td>
		</tr>
		<tr>
			<th><label for="footer_style"><?php esc_html_e( 'Footer Style', 'trustie' ); ?></label></th>
			<td>
				<select id="footer_style" name="footer_style">
					<option value="standard" <?php selected( $brand_settings['footer_style'] ?? 'standard', 'standard' ); ?>><?php esc_html_e( 'Standard (business name + address)', 'trustie' ); ?></option>
					<option value="minimal" <?php selected( $brand_settings['footer_style'] ?? 'standard', 'minimal' ); ?>><?php esc_html_e( 'Minimal (text only)', 'trustie' ); ?></option>
					<option value="detailed" <?php selected( $brand_settings['footer_style'] ?? 'standard', 'detailed' ); ?>><?php esc_html_e( 'Detailed (full business info)', 'trustie' ); ?></option>
				</select>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-envelope-open-text"></i> <?php esc_html_e( 'Email Content', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Control what appears in order status emails (packed, shipped, etc.).', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><?php esc_html_e( 'Status Tracker', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="hidden" name="brand_hub[email][show_status_tracker]" value="0">
					<input type="checkbox" name="brand_hub[email][show_status_tracker]" value="1"
					       <?php checked( $brand_settings['email']['show_status_tracker'] ?? false ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Show order progress in packed/shipped emails (Received > Packed > Shipped)', 'trustie' ); ?></span>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Order Items', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="hidden" name="brand_hub[email][show_order_items]" value="0">
					<input type="checkbox" name="brand_hub[email][show_order_items]" value="1"
					       <?php checked( $brand_settings['email']['show_order_items'] ?? true ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Show order items table in status emails', 'trustie' ); ?></span>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-shoe-prints"></i> <?php esc_html_e( 'Footer Content', 'trustie' ); ?></h2>

	<table class="form-table">
		<tr>
			<th><label for="footer_content"><?php esc_html_e( 'Footer Text', 'trustie' ); ?></label></th>
			<td>
				<textarea id="footer_content" name="footer_content" rows="3" class="large-text"><?php echo esc_textarea( $brand_settings['footer_content'] ?? '' ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Custom text displayed at the bottom of all emails. HTML allowed.', 'trustie' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Show Social Links', 'trustie' ); ?></th>
			<td>
				<label class="tracksies-toggle">
					<input type="hidden" name="footer_show_social" value="0">
					<input type="checkbox" name="footer_show_social" value="1"
					       <?php checked( $brand_settings['footer_show_social'] ?? false ); ?>>
					<span class="toggle-slider"></span>
				</label>
				<span class="toggle-label"><?php esc_html_e( 'Display social media links in email footer', 'trustie' ); ?></span>
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-card">
	<h2><i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'Social Links', 'trustie' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Social media links displayed in email footers when enabled above.', 'trustie' ); ?></p>

	<table class="form-table">
		<tr>
			<th><label for="social_facebook"><i class="fa-brands fa-facebook"></i> Facebook</label></th>
			<td>
				<input type="url" id="social_facebook" name="brand_hub[social][facebook]"
				       value="<?php echo esc_url( $brand_settings['social']['facebook'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://facebook.com/yourpage" />
			</td>
		</tr>
		<tr>
			<th><label for="social_instagram"><i class="fa-brands fa-instagram"></i> Instagram</label></th>
			<td>
				<input type="url" id="social_instagram" name="brand_hub[social][instagram]"
				       value="<?php echo esc_url( $brand_settings['social']['instagram'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://instagram.com/yourpage" />
			</td>
		</tr>
		<tr>
			<th><label for="social_twitter"><i class="fa-brands fa-x-twitter"></i> X / Twitter</label></th>
			<td>
				<input type="url" id="social_twitter" name="brand_hub[social][twitter]"
				       value="<?php echo esc_url( $brand_settings['social']['twitter'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://x.com/yourhandle" />
			</td>
		</tr>
		<tr>
			<th><label for="social_linkedin"><i class="fa-brands fa-linkedin"></i> LinkedIn</label></th>
			<td>
				<input type="url" id="social_linkedin" name="brand_hub[social][linkedin]"
				       value="<?php echo esc_url( $brand_settings['social']['linkedin'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://linkedin.com/company/yourcompany" />
			</td>
		</tr>
		<tr>
			<th><label for="social_tiktok"><i class="fa-brands fa-tiktok"></i> TikTok</label></th>
			<td>
				<input type="url" id="social_tiktok" name="brand_hub[social][tiktok]"
				       value="<?php echo esc_url( $brand_settings['social']['tiktok'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://tiktok.com/@yourpage" />
			</td>
		</tr>
		<tr>
			<th><label for="social_youtube"><i class="fa-brands fa-youtube"></i> YouTube</label></th>
			<td>
				<input type="url" id="social_youtube" name="brand_hub[social][youtube]"
				       value="<?php echo esc_url( $brand_settings['social']['youtube'] ?? '' ); ?>"
				       class="regular-text" placeholder="https://youtube.com/@yourchannel" />
			</td>
		</tr>
	</table>
</div>

<div class="tracksies-info-card">
	<i class="fa-solid fa-circle-info"></i>
	<div>
		<strong><?php esc_html_e( 'Shared Email Settings', 'trustie' ); ?></strong>
		<p><?php esc_html_e( 'These settings apply to all branded emails sent by Tracksies plugins, including order notifications (HQ), review requests (Trustie), and lead alerts (Pipesie).', 'trustie' ); ?></p>
	</div>
</div>
