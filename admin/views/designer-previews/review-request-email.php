<?php
/**
 * Designer Preview: Review Request Email
 *
 * Shows a sample review request email using Brand Hub colours, email-safe fonts,
 * and border radius settings. Uses inline styles throughout to match how real
 * emails render (no CSS variables in email clients).
 *
 * @package Trustie
 * @since 1.1.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

$brand_hub      = Tracksies_Brand_Hub::get_instance();
$brand_settings = $brand_hub->get_settings();
$business_name  = ! empty( $brand_settings['business']['name'] ) ? $brand_settings['business']['name'] : get_bloginfo( 'name' );
$logo_url       = $brand_hub->get_logo_url( 'primary' );
$logo_width     = $brand_settings['logos']['primary']['width'] ?? 180;

// Email-safe fonts (NOT theme fonts — those won't render in email clients).
$font_heading = $brand_settings['fonts']['heading'] ?? 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
$font_body    = $brand_settings['fonts']['body'] ?? 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

// Border radius from UI styles.
$radius_setting = $brand_settings['ui_styles']['border_radius'] ?? 'medium';
$radius_map     = array(
	'none'    => array( 'small' => '0', 'medium' => '0', 'large' => '0' ),
	'subtle'  => array( 'small' => '2px', 'medium' => '4px', 'large' => '6px' ),
	'medium'  => array( 'small' => '4px', 'medium' => '8px', 'large' => '12px' ),
	'rounded' => array( 'small' => '8px', 'medium' => '16px', 'large' => '24px' ),
);
$r = $radius_map[ $radius_setting ] ?? $radius_map['medium'];

// Colours from Brand Hub.
$header_bg   = $brand_settings['colours']['header_bg'] ?? $brand_settings['colours']['primary'] ?? '#3E7CB1';
$header_text = $brand_settings['colours']['header_text'] ?? '#ffffff';
$footer_bg   = $brand_settings['colours']['footer_bg'] ?? '#f9f9f9';
$footer_text = $brand_settings['colours']['footer_text'] ?? '#666666';
$primary     = $brand_settings['colours']['primary'] ?? '#3E7CB1';
$star_color  = $brand_settings['colours']['stars'] ?? '#F4AF30';
$text_color  = $brand_settings['colours']['text'] ?? '#332927';
$text_light  = $brand_settings['colours']['text_light'] ?? '#646970';
$border      = $brand_settings['colours']['border'] ?? '#e5e7eb';

// Header/footer settings.
$header_enabled = $brand_settings['header_enabled'] ?? true;
$footer_enabled = $brand_settings['footer_enabled'] ?? true;

// Sample data.
$customer_name = 'Sarah';
?>

<div style="max-width: 600px; margin: 0 auto; font-family: <?php echo esc_attr( $font_body ); ?>;">
	<!-- Data Source Indicator -->
	<div style="background: #fef3c7; color: #92400e; padding: 8px 12px; margin-bottom: 15px; border-radius: <?php echo esc_attr( $r['small'] ); ?>; font-size: 12px; display: flex; align-items: center; gap: 8px;">
		<i class="fa-solid fa-info-circle"></i>
		<?php esc_html_e( 'Preview with sample data — actual emails use your saved templates', 'trustie' ); ?>
	</div>

	<!-- Email Container -->
	<div style="background: #f5f5f5; padding: 20px;">
		<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #ffffff; border-radius: <?php echo esc_attr( $r['large'] ); ?>; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">

			<?php if ( $header_enabled ) : ?>
			<!-- Header -->
			<tr>
				<td style="background-color: <?php echo esc_attr( $header_bg ); ?>; padding: 30px; text-align: center;">
					<?php if ( $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>"
						     alt="<?php echo esc_attr( $business_name ); ?>"
						     style="max-height: 50px; max-width: <?php echo absint( min( $logo_width, 200 ) ); ?>px; display: inline-block;">
					<?php endif; ?>
					<h1 style="margin: <?php echo esc_attr( $logo_url ? '15px 0 0' : '0' ); ?>; color: <?php echo esc_attr( $header_text ); ?>; font-size: 22px; font-weight: 600; font-family: <?php echo esc_attr( $font_heading ); ?>;">
						<?php esc_html_e( "We'd love your feedback!", 'trustie' ); ?>
					</h1>
				</td>
			</tr>
			<?php endif; ?>

			<!-- Body -->
			<tr>
				<td style="padding: 40px 30px;">
					<div style="color: <?php echo esc_attr( $text_color ); ?>; font-size: 16px; line-height: 1.6;">
						<p style="margin: 0 0 20px;">
							<?php
							printf(
								/* translators: %s: customer name */
								esc_html__( 'Hi %s,', 'trustie' ),
								esc_html( $customer_name )
							);
							?>
						</p>
						<p style="margin: 0 0 20px;">
							<?php esc_html_e( 'Thank you for your recent purchase! We hope you love your new items.', 'trustie' ); ?>
						</p>
						<p style="margin: 0 0 25px; color: <?php echo esc_attr( $text_light ); ?>;">
							<?php esc_html_e( "We'd really appreciate it if you could take a moment to share your experience. Your feedback helps us improve and helps other customers make informed decisions.", 'trustie' ); ?>
						</p>
					</div>

					<!-- Product Row -->
					<div style="border: 1px solid <?php echo esc_attr( $border ); ?>; border-radius: <?php echo esc_attr( $r['medium'] ); ?>; padding: 16px; margin-bottom: 25px; display: flex; align-items: center; gap: 16px;">
						<div style="width: 64px; height: 64px; background: #f0f0f0; border-radius: <?php echo esc_attr( $r['small'] ); ?>; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
							<i class="fa-solid fa-box" style="font-size: 24px; color: <?php echo esc_attr( $text_light ); ?>;"></i>
						</div>
						<div style="flex: 1;">
							<div style="font-weight: 600; color: <?php echo esc_attr( $text_color ); ?>; margin-bottom: 4px;">
								<?php esc_html_e( 'Premium Widget Pack', 'trustie' ); ?>
							</div>
							<div style="font-size: 13px; color: <?php echo esc_attr( $text_light ); ?>;">
								<?php esc_html_e( 'Order #1234', 'trustie' ); ?>
							</div>
						</div>
						<a href="#" style="display: inline-block; background-color: <?php echo esc_attr( $primary ); ?>; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: <?php echo esc_attr( $r['small'] ); ?>; font-size: 14px; font-weight: 600; white-space: nowrap;">
							<?php esc_html_e( 'Write a Review', 'trustie' ); ?>
						</a>
					</div>

					<!-- Stars decoration -->
					<div style="text-align: center; color: <?php echo esc_attr( $star_color ); ?>; font-size: 28px; letter-spacing: 4px;">
						&#9733;&#9733;&#9733;&#9733;&#9733;
					</div>
				</td>
			</tr>

			<?php if ( $footer_enabled ) : ?>
			<!-- Footer -->
			<tr>
				<td style="padding: 20px 30px; background-color: <?php echo esc_attr( $footer_bg ); ?>; text-align: center; border-top: 1px solid <?php echo esc_attr( $border ); ?>;">
					<p style="margin: 0 0 8px; color: <?php echo esc_attr( $footer_text ); ?>; font-size: 13px; font-weight: 500;">
						<?php echo esc_html( $business_name ); ?>
					</p>
					<p style="margin: 0; color: <?php echo esc_attr( $footer_text ); ?>; font-size: 11px; opacity: 0.7;">
						<a href="#" style="color: <?php echo esc_attr( $footer_text ); ?>; text-decoration: underline;">
							<?php esc_html_e( 'Unsubscribe', 'trustie' ); ?>
						</a>
					</p>
				</td>
			</tr>
			<?php endif; ?>

		</table>
	</div>
</div>
