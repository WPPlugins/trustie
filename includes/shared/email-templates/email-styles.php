<?php
/**
 * Email Styles — Brand Hub override for WooCommerce.
 *
 * Replaces WC's emails/email-styles.php. Maps Brand Hub colours
 * to WooCommerce's CSS selectors so stock and custom emails
 * are styled consistently.
 *
 * This file is included inside a <style> block — output raw CSS only.
 *
 * @version 9.6.0
 * @package Tracksies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub = Tracksies_Brand_Hub::get_instance();
$s         = $brand_hub->get_inline_styles();
$settings  = $brand_hub->get_settings();

$radius = $s['radius_medium'] ?? '4px';
?>

/* WooCommerce Email Styles — Brand Hub */
#wrapper {
	background-color: <?php echo esc_attr( $s['background'] ); ?>;
	margin: 0;
	padding: 20px 0;
	-webkit-text-size-adjust: none !important;
	width: 100%;
}

#template_container {
	background-color: <?php echo esc_attr( $s['surface'] ); ?>;
	border: 1px solid <?php echo esc_attr( $s['border'] ); ?>;
	border-radius: <?php echo esc_attr( $radius ); ?>;
	max-width: 600px;
}

#template_header {
	background-color: <?php echo esc_attr( $s['header_bg'] ); ?>;
	border-radius: <?php echo esc_attr( $radius ); ?> <?php echo esc_attr( $radius ); ?> 0 0;
	color: <?php echo esc_attr( $s['header_text'] ); ?>;
}

#template_header h1,
#template_header h1 a {
	color: <?php echo esc_attr( $s['header_text'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_heading'] ); ?>;
}

#template_body {
	background-color: <?php echo esc_attr( $s['surface'] ); ?>;
}

#template_footer {
	background-color: <?php echo esc_attr( $s['footer_bg'] ); ?>;
	border-radius: 0 0 <?php echo esc_attr( $radius ); ?> <?php echo esc_attr( $radius ); ?>;
}

#template_footer td {
	color: <?php echo esc_attr( $s['footer_text'] ); ?>;
}

body {
	background-color: <?php echo esc_attr( $s['background'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_body'] ); ?>;
	font-size: <?php echo esc_attr( $s['font_size'] ); ?>;
	color: <?php echo esc_attr( $s['color'] ); ?>;
}

/* Headings */
h1, h2, h3, h4, h5, h6 {
	color: <?php echo esc_attr( $s['color'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_heading'] ); ?>;
	font-weight: 600;
}

h1 { font-size: <?php echo (int) $settings['font_sizes']['heading']; ?>px; }
h2 { font-size: <?php echo (int) $settings['font_sizes']['heading'] - 4; ?>px; }
h3 { font-size: <?php echo (int) $settings['font_sizes']['large']; ?>px; }

/* Links */
a {
	color: <?php echo esc_attr( $s['primary'] ); ?>;
}

/* Tables */
.td {
	border: 1px solid <?php echo esc_attr( $s['table_border'] ); ?>;
	color: <?php echo esc_attr( $s['color'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_body'] ); ?>;
}

thead .td {
	background-color: <?php echo esc_attr( $s['table_header_bg'] ); ?>;
	color: <?php echo esc_attr( $s['color'] ); ?>;
	font-weight: 600;
}

/* Buttons */
.btn,
.button,
a.btn,
a.button {
	background-color: <?php echo esc_attr( $s['primary'] ); ?>;
	border-radius: <?php echo esc_attr( $radius ); ?>;
	color: #ffffff;
	text-decoration: none;
}

/* Order items table */
.order_item {
	border-bottom: 1px solid <?php echo esc_attr( $s['table_border'] ); ?>;
}

.order_item td {
	padding: 12px;
	vertical-align: middle;
	font-family: <?php echo esc_attr( $s['font_body'] ); ?>;
}

/* Totals */
tfoot .td {
	border-top: 1px solid <?php echo esc_attr( $s['table_border'] ); ?>;
}

/* Address */
address {
	color: <?php echo esc_attr( $s['color'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_body'] ); ?>;
}

/* Paragraphs */
p {
	color: <?php echo esc_attr( $s['color'] ); ?>;
	font-family: <?php echo esc_attr( $s['font_body'] ); ?>;
}

/* Images */
img {
	border: none;
	display: inline-block;
	height: auto;
	max-width: 100%;
	outline: none;
	text-decoration: none;
}
