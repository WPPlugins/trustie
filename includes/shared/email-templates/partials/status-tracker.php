<?php
/**
 * Email Status Tracker — 3-step order progress indicator.
 *
 * Email-safe, table-based. No FontAwesome — pure Unicode characters.
 * 3 steps: Received > Packed > Shipped.
 *
 * @package Tracksies
 * @since 1.0.0
 *
 * @var int   $current_step 1 = Received, 2 = Packed, 3 = Shipped.
 * @var array $styles       Brand Hub inline styles array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Default to step 1 if not set.
$current_step = isset( $current_step ) ? (int) $current_step : 1;

// Ensure styles are available.
if ( empty( $styles ) && class_exists( 'Tracksies_Brand_Hub' ) ) {
	$styles = Tracksies_Brand_Hub::get_instance()->get_inline_styles();
}

$primary   = $styles['primary'] ?? '#3E7CB1';
$border_c  = $styles['border'] ?? '#c3c4c7';
$text_c    = $styles['text_light'] ?? '#646970';
$surface   = $styles['surface'] ?? '#ffffff';

$steps = array(
	1 => __( 'Received', 'tracksies-hq' ),
	2 => __( 'Packed', 'tracksies-hq' ),
	3 => __( 'Shipped', 'tracksies-hq' ),
);

$circle_size = 36;
$line_height = 2;
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 25px 0;">
	<tr>
		<?php $step_num = 0; ?>
		<?php foreach ( $steps as $step_index => $label ) : ?>
			<?php
			$step_num++;
			$is_complete = $step_index <= $current_step;
			$is_current  = $step_index === $current_step;
			$bg_color    = $is_complete ? $primary : $border_c;
			$icon_color  = $is_complete ? '#ffffff' : $text_c;
			// Completed steps get a checkmark, current step gets a filled circle, future steps get an empty circle.
			$icon = $is_complete ? '&#10003;' : '&#9675;';
			?>

			<!-- Step circle + label -->
			<td align="center" valign="top" style="width: 60px;">
				<table role="presentation" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td align="center">
							<!--[if mso]>
							<v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" style="height:<?php echo (int) $circle_size; ?>px;v-text-anchor:middle;width:<?php echo (int) $circle_size; ?>px;" arcsize="50%" fillcolor="<?php echo esc_attr( $bg_color ); ?>" stroke="f">
							<w:anchorlock/>
							<center style="color:<?php echo esc_attr( $icon_color ); ?>;font-size:16px;">
							<?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Unicode entity. ?>
							</center>
							</v:roundrect>
							<![endif]-->
							<!--[if !mso]><!-->
							<div style="width: <?php echo (int) $circle_size; ?>px; height: <?php echo (int) $circle_size; ?>px; border-radius: 50%; background-color: <?php echo esc_attr( $bg_color ); ?>; line-height: <?php echo (int) $circle_size; ?>px; text-align: center; font-size: 16px; color: <?php echo esc_attr( $icon_color ); ?>;">
								<?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Unicode entity. ?>
							</div>
							<!--<![endif]-->
						</td>
					</tr>
					<tr>
						<td align="center" style="padding-top: 6px;">
							<span style="font-size: 11px; color: <?php echo esc_attr( $is_complete ? $primary : $text_c ); ?>; font-weight: <?php echo $is_current ? '600' : '400'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded value. ?>;">
								<?php echo esc_html( $label ); ?>
							</span>
						</td>
					</tr>
				</table>
			</td>

			<?php if ( $step_num < count( $steps ) ) : ?>
				<?php
				// Connecting line — coloured if the NEXT step is also complete.
				$line_color = ( $step_index < $current_step ) ? $primary : $border_c;
				?>
				<!-- Connecting line -->
				<td valign="top" style="vertical-align: top; padding-top: <?php echo (int) ( $circle_size / 2 ); ?>px;">
					<div style="height: <?php echo (int) $line_height; ?>px; background-color: <?php echo esc_attr( $line_color ); ?>; margin: 0 4px;"></div>
				</td>
			<?php endif; ?>

		<?php endforeach; ?>
	</tr>
</table>
