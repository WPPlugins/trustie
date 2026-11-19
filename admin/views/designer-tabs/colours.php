<?php
/**
 * Designer Tab: Colours
 *
 * Brand colours and theme detection.
 * Shared across all Tracksies plugins.
 *
 * Synced from: shared/admin/views/designer-tabs/colours.php
 *
 * @package Tracksies
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$brand_hub    = Tracksies_Brand_Hub::get_instance();
$settings     = $brand_hub->get_settings();
$theme_colors = $brand_hub->detect_theme_colors();

// Show sections based on registered capabilities (clean, no plugin detection).
$show_rating_colours = apply_filters( 'tracksies_designer_show_rating_colours', tracksies_has_capability( 'rating' ) );
$show_widget_colours = apply_filters( 'tracksies_designer_show_widget_colours', tracksies_has_capability( 'widget' ) );
?>

<!-- Theme Colour Detection -->
<div class="tracksies-card tracksies-theme-colors-card">
	<h2>
		<i class="fa-solid fa-wand-magic-sparkles"></i>
		<?php esc_html_e( 'Your Theme Colours', 'trustie' ); ?>
	</h2>
	<?php if ( ! empty( $theme_colors ) ) : ?>
		<p class="description"><?php esc_html_e( 'Colours detected from your theme and page builder. Click any colour to copy it to your clipboard, then paste it into the colour fields below.', 'trustie' ); ?></p>

		<?php foreach ( $theme_colors as $source_key => $source ) : ?>
			<div class="theme-color-group">
				<h4><?php echo esc_html( $source['label'] ); ?></h4>
				<div class="theme-colors-grid">
					<?php foreach ( $source['colors'] as $color_key => $color ) : ?>
						<button type="button"
							class="theme-color-swatch"
							data-color="<?php echo esc_attr( $color['value'] ); ?>"
							<?php /* translators: %1$s: colour label, %2$s: hex value */ ?>
							title="<?php echo esc_attr( sprintf( __( '%1$s: %2$s - Click to copy', 'trustie' ), $color['label'], $color['value'] ) ); ?>"
							<?php /* translators: %1$s: colour label, %2$s: hex value */ ?>
							aria-label="<?php echo esc_attr( sprintf( __( 'Copy %1$s colour %2$s', 'trustie' ), $color['label'], $color['value'] ) ); ?>">
							<span class="swatch-preview" style="background-color: <?php echo esc_attr( $color['value'] ); ?>;"></span>
							<span class="swatch-label"><?php echo esc_html( $color['label'] ); ?></span>
							<span class="swatch-value"><?php echo esc_html( $color['value'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>

		<div class="theme-colors-copied-toast" style="display: none;">
			<i class="fa-solid fa-check"></i>
			<span><?php esc_html_e( 'Colour copied!', 'trustie' ); ?></span>
		</div>
	<?php else : ?>
		<?php
		// Detect what's being used.
		$theme = wp_get_theme();
		$detected_builder = '';
		// Oxygen is a plugin, not a theme, so it is invisible to wp_get_theme().
		// CT_VERSION is its guard -- OXYGEN_VSB_VERSION is not defined. Checked
		// first so an Oxygen site never falls through to the bare theme name.
		if ( defined( 'CT_VERSION' ) ) {
			/* translators: %s: Oxygen Builder version number */
			$detected_builder = sprintf( __( 'Oxygen Builder v%s', 'trustie' ), CT_VERSION );
		} elseif ( defined( 'BRICKS_VERSION' ) ) {
			/* translators: %s: Bricks Builder version number */
			$detected_builder = sprintf( __( 'Bricks Builder v%s', 'trustie' ), BRICKS_VERSION );
		} elseif ( did_action( 'elementor/loaded' ) ) {
			$detected_builder = __( 'Elementor', 'trustie' );
		} elseif ( defined( 'ET_BUILDER_PLUGIN_VERSION' ) ) {
			$detected_builder = __( 'Divi Builder', 'trustie' );
		}
		?>
		<p class="description" style="margin-bottom: 15px;">
			<i class="fa-solid fa-circle-info" style="color: #6c757d;"></i>
			<?php
			if ( $detected_builder ) {
				printf(
					/* translators: 1: theme name, 2: page builder name */
					esc_html__( 'You\'re using %1$s with %2$s.', 'trustie' ),
					'<strong>' . esc_html( $theme->get( 'Name' ) ) . '</strong>',
					'<strong>' . esc_html( $detected_builder ) . '</strong>'
				);
			} else {
				printf(
					/* translators: %s: theme name */
					esc_html__( 'You\'re using %s.', 'trustie' ),
					'<strong>' . esc_html( $theme->get( 'Name' ) ) . '</strong>'
				);
			}
			?>
		</p>
		<p class="description">
			<?php esc_html_e( 'No colours detected yet. Colours will appear here once you set them in your theme or page builder\'s global colour settings.', 'trustie' ); ?>
		</p>
		<p class="description" style="margin-top: 10px; font-size: 12px; color: #868e96;">
			<strong><?php esc_html_e( 'Tip:', 'trustie' ); ?></strong>
			<?php esc_html_e( 'Try assigning colours in Theme Styles or using global colours in your builder.', 'trustie' ); ?>
		</p>
	<?php endif; ?>
</div>

<!-- Brand Colours -->
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid fa-palette"></i> <?php esc_html_e( 'Brand Colours', 'trustie' ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-shared">
			<i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'All Plugins', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php esc_html_e( 'Your core brand colours used throughout emails, documents, reviews, and widgets.', 'trustie' ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="colour_primary"><?php esc_html_e( 'Primary', 'trustie' ); ?></label>
			<input type="color" id="colour_primary" name="brand_hub[colours][primary]"
			       value="<?php echo esc_attr( $settings['colours']['primary'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['primary'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Primary button background, links, active states.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_secondary"><?php esc_html_e( 'Secondary', 'trustie' ); ?></label>
			<input type="color" id="colour_secondary" name="brand_hub[colours][secondary]"
			       value="<?php echo esc_attr( $settings['colours']['secondary'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['secondary'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Secondary button background, hover states.', 'trustie' ); ?></p>
		</div>

		<?php
		// Custom button text colours require Tracksies HQ; Free uses white text.
		$show_advanced_buttons = defined( 'TRACKSIES_PLUGIN_FILE' );
		if ( $show_advanced_buttons ) :
		?>
		<div class="color-field">
			<label for="colour_button_primary_text"><?php esc_html_e( 'Primary Button Text', 'trustie' ); ?></label>
			<input type="color" id="colour_button_primary_text" name="brand_hub[colours][button_primary_text]"
			       value="<?php echo esc_attr( $settings['colours']['button_primary_text'] ?? '#ffffff' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['button_primary_text'] ?? '#ffffff' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Text on primary buttons.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_button_secondary_text"><?php esc_html_e( 'Secondary Button Text', 'trustie' ); ?></label>
			<input type="color" id="colour_button_secondary_text" name="brand_hub[colours][button_secondary_text]"
			       value="<?php echo esc_attr( $settings['colours']['button_secondary_text'] ?? '#ffffff' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['button_secondary_text'] ?? '#ffffff' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Text on secondary buttons.', 'trustie' ); ?></p>
		</div>
		<?php endif; ?>

		<div class="color-field">
			<label for="colour_accent"><?php esc_html_e( 'Accent', 'trustie' ); ?></label>
			<input type="color" id="colour_accent" name="brand_hub[colours][accent]"
			       value="<?php echo esc_attr( $settings['colours']['accent'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['accent'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Attention-grabbing elements.', 'trustie' ); ?></p>
		</div>
	</div>

</div>

<?php if ( $show_rating_colours ) : ?>
<!-- Rating Colours -->
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid fa-star"></i> <?php esc_html_e( 'Rating Colours', 'trustie' ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-trustie">
			<i class="fa-solid fa-star"></i> <?php esc_html_e( 'Trustie', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php esc_html_e( 'Colours for star ratings and review scores in reviews and testimonials.', 'trustie' ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="colour_stars"><?php esc_html_e( 'Star Colour', 'trustie' ); ?></label>
			<input type="color" id="colour_stars" name="brand_hub[colours][stars]"
			       value="<?php echo esc_attr( $settings['colours']['stars'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['stars'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Filled stars in ratings.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_rating_bar_bg"><?php esc_html_e( 'Empty Stars', 'trustie' ); ?></label>
			<input type="color" id="colour_rating_bar_bg" name="brand_hub[colours][rating_bar_bg]"
			       value="<?php echo esc_attr( $settings['colours']['rating_bar_bg'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['rating_bar_bg'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Empty/unfilled stars.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_review_verified"><?php esc_html_e( 'Verified Badge', 'trustie' ); ?></label>
			<input type="color" id="colour_review_verified" name="brand_hub[colours][review_verified]"
			       value="<?php echo esc_attr( $settings['colours']['review_verified'] ?? '#00a32a' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['review_verified'] ?? '#00a32a' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Verified buyer checkmark.', 'trustie' ); ?></p>
		</div>
	</div>

</div>

<?php if ( $show_widget_colours ) : ?>
<!-- Widget Colours -->
<?php
$widget_header_bg = $settings['colours']['widget_header_bg'] ?? $settings['colours']['primary'] ?? '#0073aa';
$widget_header_text = $settings['colours']['widget_header_text'] ?? '#ffffff';
?>
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid fa-comment-dots"></i> <?php esc_html_e( 'Widget Colours', 'trustie' ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-trustie">
			<i class="fa-solid fa-star"></i> <?php esc_html_e( 'Trustie', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php esc_html_e( 'Colours for the floating review widget tab and header.', 'trustie' ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="widget_header_bg"><?php esc_html_e( 'Tab & Header Background', 'trustie' ); ?></label>
			<input type="color" id="widget_header_bg" name="brand_hub[colours][widget_header_bg]"
			       value="<?php echo esc_attr( $widget_header_bg ); ?>" />
			<input type="text" id="widget_header_bg_text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $widget_header_bg ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Background for floating tab and panel header.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="widget_header_text"><?php esc_html_e( 'Tab & Header Text', 'trustie' ); ?></label>
			<input type="color" id="widget_header_text" name="brand_hub[colours][widget_header_text]"
			       value="<?php echo esc_attr( $widget_header_text ); ?>" />
			<input type="text" id="widget_header_text_text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $widget_header_text ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Text for tab label and header title.', 'trustie' ); ?></p>
		</div>
	</div>

</div>
<?php endif; // widget colours ?>
<?php endif; // rating colours ?>

<?php
// Show document colours based on capability (clean, no plugin detection).
$has_documents = tracksies_has_capability( 'documents' );
$section_title = $has_documents
	? __( 'Document & Email Colours', 'trustie' )
	: __( 'Email Colours', 'trustie' );
$section_desc = $has_documents
	? __( 'Colours for headers and footers in PDFs (invoices, packing slips) and emails.', 'trustie' )
	: __( 'Colours for headers and footers in emails.', 'trustie' );
$section_icon = $has_documents ? 'fa-file-lines' : 'fa-envelope';
?>
<!-- Email / Document Header/Footer -->
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid <?php echo esc_attr( $section_icon ); ?>"></i> <?php echo esc_html( $section_title ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-shared">
			<i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'All Plugins', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php echo esc_html( $section_desc ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="colour_header_bg"><?php esc_html_e( 'Header Background', 'trustie' ); ?></label>
			<input type="color" id="colour_header_bg" name="brand_hub[colours][header_bg]"
			       value="<?php echo esc_attr( $settings['colours']['header_bg'] ?? '#2271b1' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['header_bg'] ?? '#2271b1' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Banner/header background in documents and emails.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_header_text"><?php esc_html_e( 'Header Text', 'trustie' ); ?></label>
			<input type="color" id="colour_header_text" name="brand_hub[colours][header_text]"
			       value="<?php echo esc_attr( $settings['colours']['header_text'] ?? '#ffffff' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['header_text'] ?? '#ffffff' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Text colour on header backgrounds.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_footer_bg"><?php esc_html_e( 'Footer Background', 'trustie' ); ?></label>
			<input type="color" id="colour_footer_bg" name="brand_hub[colours][footer_bg]"
			       value="<?php echo esc_attr( $settings['colours']['footer_bg'] ?? '#f0f0f1' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['footer_bg'] ?? '#f0f0f1' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Footer area background.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_footer_text"><?php esc_html_e( 'Footer Text', 'trustie' ); ?></label>
			<input type="color" id="colour_footer_text" name="brand_hub[colours][footer_text]"
			       value="<?php echo esc_attr( $settings['colours']['footer_text'] ?? '#646970' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['footer_text'] ?? '#646970' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Text colour in footer areas.', 'trustie' ); ?></p>
		</div>
	</div>


</div>

<!-- Text & Background -->
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid fa-fill-drip"></i> <?php esc_html_e( 'Text & Background', 'trustie' ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-shared">
			<i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'All Plugins', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php esc_html_e( 'Colours for page backgrounds, card surfaces, text, and borders.', 'trustie' ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="colour_text"><?php esc_html_e( 'Text', 'trustie' ); ?></label>
			<input type="color" id="colour_text" name="brand_hub[colours][text]"
			       value="<?php echo esc_attr( $settings['colours']['text'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['text'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Headings, body text.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_text_light"><?php esc_html_e( 'Light Text', 'trustie' ); ?></label>
			<input type="color" id="colour_text_light" name="brand_hub[colours][text_light]"
			       value="<?php echo esc_attr( $settings['colours']['text_light'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['text_light'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Captions, meta text.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_background"><?php esc_html_e( 'Background', 'trustie' ); ?></label>
			<input type="color" id="colour_background" name="brand_hub[colours][background]"
			       value="<?php echo esc_attr( $settings['colours']['background'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['background'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Page/section backgrounds.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_surface"><?php esc_html_e( 'Surface', 'trustie' ); ?></label>
			<input type="color" id="colour_surface" name="brand_hub[colours][surface]"
			       value="<?php echo esc_attr( $settings['colours']['surface'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['surface'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Cards, panels, modals.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_border"><?php esc_html_e( 'Borders', 'trustie' ); ?></label>
			<input type="color" id="colour_border" name="brand_hub[colours][border]"
			       value="<?php echo esc_attr( $settings['colours']['border'] ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['border'] ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Card edges, dividers.', 'trustie' ); ?></p>
		</div>
	</div>
</div>

<!-- Status Colours -->
<div class="tracksies-card">
	<div class="tracksies-card-header">
		<h2><i class="fa-solid fa-circle-exclamation"></i> <?php esc_html_e( 'Status Colours', 'trustie' ); ?></h2>
		<span class="tracksies-plugin-badge tracksies-badge-shared">
			<i class="fa-solid fa-share-nodes"></i> <?php esc_html_e( 'All Plugins', 'trustie' ); ?>
		</span>
	</div>
	<p class="description"><?php esc_html_e( 'Colours for success, warning, error, and informational states across dashboards, order statuses, and notifications.', 'trustie' ); ?></p>

	<div class="tracksies-color-grid">
		<div class="color-field">
			<label for="colour_success"><?php esc_html_e( 'Success', 'trustie' ); ?></label>
			<input type="color" id="colour_success" name="brand_hub[colours][success]"
			       value="<?php echo esc_attr( $settings['colours']['success'] ?? '#7EB77F' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['success'] ?? '#7EB77F' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Completed, shipped, approved states.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_warning"><?php esc_html_e( 'Warning', 'trustie' ); ?></label>
			<input type="color" id="colour_warning" name="brand_hub[colours][warning]"
			       value="<?php echo esc_attr( $settings['colours']['warning'] ?? '#F4AF30' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['warning'] ?? '#F4AF30' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Elevated priority, pending, on-hold states.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_error"><?php esc_html_e( 'Error', 'trustie' ); ?></label>
			<input type="color" id="colour_error" name="brand_hub[colours][error]"
			       value="<?php echo esc_attr( $settings['colours']['error'] ?? '#E34D4E' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['error'] ?? '#E34D4E' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Urgent priority, failed, cancelled states.', 'trustie' ); ?></p>
		</div>

		<div class="color-field">
			<label for="colour_info"><?php esc_html_e( 'Info', 'trustie' ); ?></label>
			<input type="color" id="colour_info" name="brand_hub[colours][info]"
			       value="<?php echo esc_attr( $settings['colours']['info'] ?? '#3E7CB1' ); ?>" />
			<input type="text" class="color-value" maxlength="7"
			       value="<?php echo esc_attr( $settings['colours']['info'] ?? '#3E7CB1' ); ?>" />
			<p class="color-hint"><?php esc_html_e( 'Processing, informational, in-progress states.', 'trustie' ); ?></p>
		</div>
	</div>
</div>

<?php
/**
 * Hook for plugins to add their own colour sections.
 *
 * @since 1.2.0
 * @param array $settings Current brand hub settings.
 */
do_action( 'tracksies_designer_colours_sections', $settings );
?>
