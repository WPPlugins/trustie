<?php
/**
 * Tracksies Designer page.
 *
 * Unified settings interface for branding, colours, UI styles, and features.
 * Supports dynamic tabs registered via filters for plugin extensibility.
 *
 * @package Trustie
 * @since 1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

// Get the Designer API for dynamic tabs/previews.
$designer_api = tracksies_designer_api();
$tabs         = $designer_api->get_tabs();
$previews     = $designer_api->get_previews();
$group_labels = $designer_api->get_preview_group_labels();

// Determine current tab.
$tab_keys    = array_keys( $tabs );
$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ( ! empty( $tab_keys ) ? $tab_keys[0] : 'branding' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Ensure current tab exists.
if ( ! isset( $tabs[ $current_tab ] ) && ! empty( $tab_keys ) ) {
	$current_tab = $tab_keys[0];
}

// Get Brand Hub settings.
$brand_hub = Tracksies_Brand_Hub::get_instance();
$settings  = $brand_hub->get_settings();
?>

<div class="wrap tracksies-wrap tracksies-designer">
	<h1 class="wp-heading-inline">
		<i class="fa-solid fa-palette"></i>
		<?php esc_html_e( 'Designer', 'trustie' ); ?>
	</h1>
	<p class="tracksies-subtitle">
		<?php esc_html_e( 'Control branding, colours, and how reviews and testimonials look across your site.', 'trustie' ); ?>
	</p>

	<div class="tracksies-designer-layout tracksies-designer-two-column">
		<!-- Settings Panel (Left) -->
		<div class="tracksies-designer-settings">
			<form id="tracksies-designer-form" class="tracksies-form">
				<?php wp_nonce_field( 'trustie_designer', 'trustie_designer_nonce' ); ?>

				<!-- Tab Navigation -->
				<nav class="nav-tab-wrapper tracksies-tabs">
					<?php foreach ( $tabs as $tab_id => $tab ) : ?>
						<a href="#<?php echo esc_attr( $tab_id ); ?>"
						   class="nav-tab <?php echo esc_attr( $current_tab === $tab_id ? 'nav-tab-active' : '' ); ?>"
						   data-tab="<?php echo esc_attr( $tab_id ); ?>">
							<i class="<?php echo esc_attr( $tab['icon'] ?? 'fa-solid fa-cog' ); ?>"></i>
							<?php echo esc_html( $tab['label'] ); ?>
						</a>
					<?php endforeach; ?>
				</nav>

				<!-- Tab Content Panels -->
				<?php foreach ( $tabs as $tab_id => $tab ) : ?>
					<div class="tracksies-tab-content <?php echo esc_attr( $current_tab === $tab_id ? 'active' : '' ); ?>" data-tab="<?php echo esc_attr( $tab_id ); ?>">
						<?php $designer_api->render_tab( $tab_id, $settings ); ?>
					</div>
				<?php endforeach; ?>

				<!-- Save Button (Floating) -->
				<div class="tracksies-save-bar">
					<button type="submit" class="button button-primary button-hero" id="save-designer">
						<i class="fa-solid fa-save"></i>
						<?php esc_html_e( 'Save Changes', 'trustie' ); ?>
					</button>
					<span class="save-status"></span>
				</div>
			</form>
		</div>

		<!-- Preview Panel (Right) -->
		<div class="tracksies-designer-preview">
			<div class="preview-header">
				<h3>
					<i class="fa-solid fa-eye"></i>
					<?php esc_html_e( 'Preview', 'trustie' ); ?>
				</h3>
				<?php if ( ! empty( $previews ) ) : ?>
				<div class="preview-controls">
					<select id="preview-type" class="preview-type-select">
						<?php foreach ( $previews as $group => $group_previews ) : ?>
							<?php if ( ! empty( $group_previews ) ) : ?>
								<optgroup label="<?php echo esc_attr( $group_labels[ $group ] ?? ucfirst( $group ) ); ?>">
									<?php foreach ( $group_previews as $preview_id => $preview ) : ?>
										<option value="<?php echo esc_attr( $preview_id ); ?>">
											<?php echo esc_html( $preview['label'] ); ?>
										</option>
									<?php endforeach; ?>
								</optgroup>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
					<button type="button" id="refresh-preview" class="button button-small" title="<?php esc_attr_e( 'Refresh preview', 'trustie' ); ?>">
						<i class="fa-solid fa-rotate"></i>
					</button>
				</div>
				<?php endif; ?>
			</div>
			<div class="preview-container">
				<div class="preview-frame-wrapper">
					<iframe id="preview-frame" src="about:blank" title="<?php esc_attr_e( 'Preview', 'trustie' ); ?>"></iframe>
					<div class="preview-loading" style="display: none;">
						<i class="fa-solid fa-spinner fa-spin"></i>
						<span><?php esc_html_e( 'Loading preview...', 'trustie' ); ?></span>
					</div>
				</div>
			</div>
			<div class="preview-footer">
				<p class="description">
					<i class="fa-solid fa-circle-info"></i>
					<?php esc_html_e( 'Preview updates when you save changes.', 'trustie' ); ?>
				</p>
			</div>
		</div>
	</div>
</div>
