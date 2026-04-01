<?php
/**
 * Email Header — Brand Hub override for WooCommerce.
 *
 * Replaces WC's emails/email-header.php with Brand Hub-styled header.
 * Opens the HTML document, outer wrapper table, Brand Hub header, and body content area.
 *
 * @version 9.6.0
 * @package Tracksies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub = Tracksies_Brand_Hub::get_instance();
$styles    = $brand_hub->get_inline_styles();
$settings  = $brand_hub->get_settings();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></title>
	<?php
	// Load Brand Hub email styles via wp_add_inline_style for WP.org compliance.
	$email_styles_path = dirname( __FILE__ ) . '/email-styles.php';
	if ( file_exists( $email_styles_path ) ) {
		ob_start();
		include $email_styles_path;
		$email_css = ob_get_clean();
		wp_register_style( 'tracksies-email-styles', false, array(), TRACKSIES_BRAND_HUB_VERSION );
		wp_add_inline_style( 'tracksies-email-styles', wp_kses( $email_css, array() ) );
		wp_print_styles( array( 'tracksies-email-styles' ) );
	}
	?>
</head>
<body style="margin: 0; padding: 0; background-color: <?php echo esc_attr( $styles['background'] ); ?>; font-family: <?php echo esc_attr( $styles['font_body'] ); ?>; font-size: <?php echo esc_attr( $styles['font_size'] ); ?>; color: <?php echo esc_attr( $styles['color'] ); ?>; -webkit-text-size-adjust: none;">
	<!-- Outer wrapper table -->
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo esc_attr( $styles['background'] ); ?>;">
		<tr>
			<td align="center" style="padding: 20px 0;">
				<!-- Inner 600px container -->
				<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: <?php echo esc_attr( $styles['surface'] ); ?>; border: 1px solid <?php echo esc_attr( $styles['border'] ); ?>; max-width: 600px; width: 100%;">
					<!-- Brand Hub Header -->
					<tr>
						<td>
							<?php echo wp_kses_post( $brand_hub->render_header( 'email' ) ); ?>
						</td>
					</tr>
					<!-- Body Content -->
					<tr>
						<td style="padding: 30px; background-color: <?php echo esc_attr( $styles['surface'] ); ?>;">
							<?php if ( $email_heading ) : ?>
								<h1 style="margin: 0 0 20px; color: <?php echo esc_attr( $styles['color'] ); ?>; font-family: <?php echo esc_attr( $styles['font_heading'] ); ?>; font-size: <?php echo esc_attr( $settings['font_sizes']['heading'] ); ?>px; font-weight: 600; line-height: 1.3;">
									<?php echo wp_kses_post( $email_heading ); ?>
								</h1>
							<?php endif; ?>
