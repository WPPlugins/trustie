<?php
/**
 * Shared Settings Features Tab View.
 *
 * Renders the Features tab with module tiles for the "modules" category.
 * Include this file from any settings page that needs to display feature toggles.
 *
 * Expects these variables to be set before including:
 * - $features_manager (Tracksies_Features instance)
 * - $categories (array from get_categories())
 * - $current_subtab (string, defaults to 'modules')
 *
 * @package Tracksies
 * @since 1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables from parent include scope.

// Ensure required variables are set.
if ( ! isset( $features_manager ) || ! isset( $categories ) ) {
	return;
}

// Default subtab.
if ( ! isset( $current_subtab ) ) {
	$current_subtab = 'modules';
}

// Categories managed elsewhere (not in Features subtabs).
// Communications → Woo Settings > Emails tab.
// Integrations → Settings > Integrations tab.
// Tools → Settings > Seeder tab.
$excluded_categories = array( 'communications', 'integrations', 'tools' );

// Only show categories that have features and aren't handled elsewhere.
$available_categories = array();
foreach ( $categories as $cat_key => $cat_info ) {
	if ( in_array( $cat_key, $excluded_categories, true ) ) {
		continue;
	}
	$cat_features = $features_manager->get_by_category( $cat_key );
	if ( ! empty( $cat_features ) ) {
		$available_categories[ $cat_key ] = $cat_info;
	}
}

// If current subtab has no features, default to first available.
if ( ! isset( $available_categories[ $current_subtab ] ) && ! empty( $available_categories ) ) {
	$current_subtab = array_key_first( $available_categories );
}
?>

<div class="tracksies-features-settings">
	<!-- Helpful notice -->
	<div class="tracksies-features-notice">
		<i class="fa-solid fa-lightbulb"></i>
		<span><?php esc_html_e( 'Turn off features you don\'t use. Like switching off a light in an empty room, every little bit helps your site run more efficiently.', 'trustie' ); ?></span>
	</div>

	<?php if ( count( $available_categories ) > 1 ) : ?>
	<!-- Sub-tab Navigation (only show if multiple categories) -->
	<div class="tracksies-subtab-nav">
		<?php foreach ( $available_categories as $cat_key => $cat_info ) : ?>
			<a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'features', 'subtab' => $cat_key ) ) ); ?>"
			   class="tracksies-subtab <?php echo esc_attr( $current_subtab === $cat_key ? 'active' : '' ); ?>"
			   data-subtab="<?php echo esc_attr( $cat_key ); ?>">
				<i class="fa-solid <?php echo esc_attr( $cat_info['icon'] ); ?>"></i>
				<?php echo esc_html( $cat_info['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<!-- Sub-tab Content -->
	<?php foreach ( $available_categories as $cat_key => $cat_info ) : ?>
		<?php
		$cat_features = $features_manager->get_by_category( $cat_key );
		$is_active    = $current_subtab === $cat_key;
		?>
		<div class="tracksies-subtab-content <?php echo esc_attr( $is_active ? 'active' : '' ); ?>"
		     data-subtab="<?php echo esc_attr( $cat_key ); ?>"
		     style="<?php echo esc_attr( $is_active ? '' : 'display: none;' ); ?>">
			<p class="description">
				<?php echo esc_html( $cat_info['description'] ); ?>
			</p>

			<?php if ( empty( $cat_features ) ) : ?>
				<div class="tracksies-empty-state">
					<i class="fa-solid <?php echo esc_attr( $cat_info['icon'] ); ?> fa-2x"></i>
					<p><?php esc_html_e( 'No features available in this category yet.', 'trustie' ); ?></p>
				</div>
			<?php elseif ( 'modules' === $cat_key ) : ?>
				<!-- Modules as plugin tiles -->
				<div class="tracksies-module-tiles">
					<?php foreach ( $cat_features as $parent_key => $parent ) : ?>
						<?php
						// Determine plugin icon and color - Tracksies brand colours.
						$tile_icon  = 'fa-cart-shopping';
						$tile_color = '#3E7CB1'; // Default to HQ blue.
						if ( strpos( $parent_key, 'woo' ) !== false || strpos( $parent_key, 'hq' ) !== false ) {
							$tile_icon  = 'fa-cart-shopping';
							$tile_color = '#3E7CB1'; // Woo blue.
						} elseif ( strpos( $parent_key, 'trustie' ) !== false ) {
							$tile_icon  = 'fa-star';
							$tile_color = '#F4AF30'; // Trustie gold.
						} elseif ( strpos( $parent_key, 'packsie' ) !== false ) {
							$tile_icon  = 'fa-gift';
							$tile_color = '#deb6d8'; // Packsie Pink.
						} elseif ( strpos( $parent_key, 'pipeline' ) !== false || strpos( $parent_key, 'pipesie' ) !== false ) {
							$tile_icon  = 'fa-flag';
							$tile_color = '#7EB77F'; // Pipesie green.
						} elseif ( strpos( $parent_key, 'squizzie' ) !== false ) {
							$tile_icon  = 'fa-chart-pie';
							$tile_color = '#BB528A'; // Squizzie mulberry.
						} elseif ( strpos( $parent_key, 'perkie' ) !== false ) {
							$tile_icon  = 'fa-heart';
							$tile_color = '#E7722F'; // Perkie orange.
						} elseif ( strpos( $parent_key, 'linksie' ) !== false ) {
							$tile_icon  = 'fa-arrow-up-right-from-square';
							$tile_color = '#2AA9A9'; // Linksie teal.
						}
						?>
						<div class="tracksies-module-tile <?php echo esc_attr( $parent['enabled'] ? 'is-enabled' : 'is-disabled' ); ?>"
						     data-module="<?php echo esc_attr( $parent_key ); ?>"
						     style="--tile-color: <?php echo esc_attr( $tile_color ); ?>;">
							<div class="module-tile-header">
								<div class="module-tile-icon">
									<i class="fa-solid <?php echo esc_attr( $tile_icon ); ?>"></i>
								</div>
								<div class="module-tile-info">
									<h3><?php echo esc_html( $parent['label'] ); ?></h3>
									<p><?php echo esc_html( $parent['description'] ); ?></p>
								</div>
								<label class="tracksies-toggle module-master-toggle">
									<input type="checkbox"
										   class="tracksies-feature-checkbox"
										   data-feature="<?php echo esc_attr( $parent_key ); ?>"
										   <?php checked( $parent['enabled'] ); ?>>
									<span class="tracksies-toggle-slider"></span>
								</label>
							</div>

							<?php if ( ! empty( $parent['children'] ) ) : ?>
								<?php
								// Define feature groups for better organization.
								$feature_groups = array(
									'modules.hq' => array(
										'intelligence' => array(
											'label' => __( 'Customer Intelligence', 'trustie' ),
											'icon'  => 'fa-brain',
											'features' => array( 'hq.tags', 'hq.aliases', 'hq.intel_panel' ),
										),
										'orders' => array(
											'label' => __( 'Order Processing', 'trustie' ),
											'icon'  => 'fa-clipboard-list',
											'features' => array( 'hq.order_statuses', 'hq.order_sync', 'hq.digital_auto_complete' ),
										),
										'fulfilment' => array(
											'label' => __( 'Fulfilment', 'trustie' ),
											'icon'  => 'fa-truck-fast',
											'features' => array( 'hq.tracking', 'hq.packed_by', 'hq.priority', 'hq.split_packing', 'hq.packing_dashboard', 'hq.returns', 'hq.priority_rules' ),
										),
										'communications' => array(
											'label' => __( 'Communications', 'trustie' ),
											'icon'  => 'fa-envelope',
											'features' => array( 'hq.emails', 'hq.pdf', 'hq.form_capture', 'hq.reports' ),
										),
										'admin' => array(
											'label' => __( 'Admin Tools', 'trustie' ),
											'icon'  => 'fa-screwdriver-wrench',
											'features' => array( 'hq.import', 'hq.audit_log', 'hq.interactions' ),
										),
									),
									'modules.trustie' => array(
										'reviews' => array(
											'label' => __( 'Reviews', 'trustie' ),
											'icon'  => 'fa-star',
											// Direct children of modules.trustie - grandchildren auto-expand.
											'features' => array( 'trustie.reviews' ),
										),
										'display' => array(
											'label' => __( 'Display', 'trustie' ),
											'icon'  => 'fa-desktop',
											'features' => array( 'trustie.floating_widget', 'trustie.testimonials', 'trustie.site_reviews' ),
										),
										'admin' => array(
											'label' => __( 'Admin Tools', 'trustie' ),
											'icon'  => 'fa-screwdriver-wrench',
											'features' => array( 'trustie.moderation' ),
										),
										'integrations' => array(
											'label' => __( 'Integrations', 'trustie' ),
											'icon'  => 'fa-plug',
											'features' => array( 'trustie.google_reviews', 'trustie.merchant_feed', 'integrations.review_import' ),
										),
									),
									'modules.squizzie' => array(
										'analytics' => array(
											'label' => __( 'Analytics', 'trustie' ),
											'icon'  => 'fa-chart-line',
											'features' => array( 'squizzie.dashboard', 'squizzie.charts', 'squizzie.clv', 'squizzie.profit' ),
										),
										'reports' => array(
											'label' => __( 'Reports', 'trustie' ),
											'icon'  => 'fa-file-lines',
											// Direct child only - squizzie.pdf, scheduler, templates auto-expand.
											'features' => array( 'squizzie.reports' ),
										),
										'integrations' => array(
											'label' => __( 'Integrations', 'trustie' ),
											'icon'  => 'fa-plug',
											'features' => array( 'squizzie.google_analytics' ),
										),
									),
									'modules.packsie' => array(
										'packing' => array(
											'label' => __( 'Packing', 'trustie' ),
											'icon'  => 'fa-boxes-stacked',
											'features' => array( 'packsie.dashboard', 'packsie.staff_dashboard' ),
										),
										'returns' => array(
											'label' => __( 'Returns', 'trustie' ),
											'icon'  => 'fa-rotate-left',
											'features' => array( 'packsie.returns_tab' ),
										),
										'staff' => array(
											'label' => __( 'Staff', 'trustie' ),
											'icon'  => 'fa-users',
											'features' => array( 'packsie.staff' ),
										),
									),
								);

								// Also map Trustie Free to Trustie Pro's groups with adjusted feature keys.
								if ( ! isset( $feature_groups['modules.trustie_free'] ) && isset( $feature_groups['modules.trustie'] ) ) {
									$feature_groups['modules.trustie_free'] = array(
										'reviews' => array(
											'label' => __( 'Reviews', 'trustie' ),
											'icon'  => 'fa-star',
											'features' => array( 'trustie_free.reviews' ),
										),
										'display' => array(
											'label' => __( 'Display', 'trustie' ),
											'icon'  => 'fa-desktop',
											'features' => array( 'trustie_free.floating_widget', 'trustie_free.testimonials' ),
										),
										'admin' => array(
											'label' => __( 'Admin Tools', 'trustie' ),
											'icon'  => 'fa-screwdriver-wrench',
											'features' => array( 'trustie_free.moderation' ),
										),
										'integrations' => array(
											'label' => __( 'Integrations', 'trustie' ),
											'icon'  => 'fa-plug',
											'features' => array( 'trustie_free.google_reviews' ),
										),
									);
								}

								// Check if this module has groups defined.
								$module_groups = $feature_groups[ $parent_key ] ?? null;
								?>
								<div class="module-tile-features <?php echo esc_attr( $parent['enabled'] ? '' : 'tracksies-hidden' ); ?>">
									<?php if ( $module_groups ) : ?>
										<?php foreach ( $module_groups as $group_key => $group ) : ?>
											<?php
											// Get features in this group that are direct children of the module.
											// Grandchildren of these features auto-expand in the render.
											$group_features = array();
											foreach ( $group['features'] as $feature_key ) {
												if ( isset( $parent['children'][ $feature_key ] ) ) {
													$group_features[ $feature_key ] = $parent['children'][ $feature_key ];
												}
											}
											if ( empty( $group_features ) ) {
												continue;
											}
											// Count all features including grandchildren.
											$total_feature_count = 0;
											foreach ( $group_features as $gf ) {
												$total_feature_count++; // Count the child.
												if ( ! empty( $gf['children'] ) ) {
													$total_feature_count += count( $gf['children'] ); // Add grandchildren.
												}
											}
											?>
											<div class="module-feature-group" data-group="<?php echo esc_attr( $group_key ); ?>">
												<div class="module-feature-group-header" role="button" tabindex="0">
													<i class="fa-solid <?php echo esc_attr( $group['icon'] ); ?>"></i>
													<span><?php echo esc_html( $group['label'] ); ?></span>
													<span class="group-count"><?php echo esc_html( $total_feature_count ); ?></span>
													<i class="fa-solid fa-chevron-down group-toggle-icon"></i>
												</div>
												<div class="module-feature-group-content">
													<?php foreach ( $group_features as $child_key => $child ) : ?>
														<?php
														$child_requirement     = $child['requires'] ?? null;
														$child_requirement_met = $child['requirement_met'] ?? true;
														$child_disabled        = ! $parent['enabled'] || ! $child_requirement_met;
														$show_requirement_label = null;
														if ( ! $child_requirement_met && $child_requirement ) {
															$show_requirement_label = $features_manager->get_requirement_label( $child_requirement );
														}
														?>
														<div class="module-feature-row <?php echo esc_attr( ! $child_requirement_met ? 'requirement-not-met' : '' ); ?>">
															<div class="module-feature-info">
																<strong><?php echo esc_html( $child['label'] ); ?></strong>
																<?php if ( $show_requirement_label ) : ?>
																	<span class="module-feature-requirement">
																		<i class="fa-solid fa-lock"></i>
																		<?php echo esc_html( $show_requirement_label ); ?>
																	</span>
																<?php else : ?>
																	<span class="module-feature-desc"><?php echo esc_html( $child['description'] ); ?></span>
																<?php endif; ?>
															</div>
															<label class="tracksies-toggle tracksies-toggle-small">
																<input type="checkbox"
																	   class="tracksies-feature-checkbox"
																	   data-feature="<?php echo esc_attr( $child_key ); ?>"
																	   data-parent="<?php echo esc_attr( $parent_key ); ?>"
																	   <?php checked( $child['enabled'] ); ?>
																	   <?php disabled( $child_disabled ); ?>>
																<span class="tracksies-toggle-slider"></span>
															</label>
														</div>
														<?php
														// Render grandchildren if they exist.
														if ( ! empty( $child['children'] ) ) :
															foreach ( $child['children'] as $grandchild_key => $grandchild ) :
																$gc_disabled = ! $parent['enabled'] || ! $child['enabled'];
																?>
																<div class="module-feature-row module-feature-grandchild <?php echo esc_attr( ( ! $parent['enabled'] || ! $child['enabled'] ) ? 'tracksies-hidden' : '' ); ?>">
																	<div class="module-feature-info">
																		<strong><?php echo esc_html( $grandchild['label'] ); ?></strong>
																		<span class="module-feature-desc"><?php echo esc_html( $grandchild['description'] ); ?></span>
																	</div>
																	<label class="tracksies-toggle tracksies-toggle-small">
																		<input type="checkbox"
																			   class="tracksies-feature-checkbox"
																			   data-feature="<?php echo esc_attr( $grandchild_key ); ?>"
																			   data-parent="<?php echo esc_attr( $child_key ); ?>"
																			   <?php checked( $grandchild['enabled'] ); ?>
																			   <?php disabled( $gc_disabled ); ?>>
																		<span class="tracksies-toggle-slider"></span>
																	</label>
																</div>
																<?php
															endforeach;
														endif;
														?>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endforeach; ?>
									<?php else : ?>
									<?php // No groups defined - render flat list as before. ?>
									<?php foreach ( $parent['children'] as $child_key => $child ) : ?>
										<?php
										// Check if this child has requirements.
										$child_requirement     = $child['requires'] ?? null;
										$child_requirement_met = $child['requirement_met'] ?? true;
										$child_disabled        = ! $parent['enabled'] || ! $child_requirement_met;

										// Determine which requirement to show.
										$show_requirement_label = null;
										if ( ! $child_requirement_met ) {
											if ( $child_requirement ) {
												$show_requirement_label = $features_manager->get_requirement_label( $child_requirement );
											} else {
												// Inherited from parent.
												$parent_def = $features_manager->get_definition( $parent_key );
												if ( $parent_def && ! empty( $parent_def['requires'] ) ) {
													$show_requirement_label = $features_manager->get_requirement_label( $parent_def['requires'] );
												}
											}
										}
										?>
										<div class="module-feature-row <?php echo esc_attr( ! $child_requirement_met ? 'requirement-not-met' : '' ); ?>">
											<div class="module-feature-info">
												<strong><?php echo esc_html( $child['label'] ); ?></strong>
												<?php if ( $show_requirement_label ) : ?>
													<span class="module-feature-requirement">
														<i class="fa-solid fa-lock"></i>
														<?php echo esc_html( $show_requirement_label ); ?>
													</span>
												<?php else : ?>
													<span class="module-feature-desc"><?php echo esc_html( $child['description'] ); ?></span>
												<?php endif; ?>
											</div>
											<label class="tracksies-toggle tracksies-toggle-small">
												<input type="checkbox"
													   class="tracksies-feature-checkbox"
													   data-feature="<?php echo esc_attr( $child_key ); ?>"
													   data-parent="<?php echo esc_attr( $parent_key ); ?>"
													   <?php checked( $child['enabled'] ); ?>
													   <?php disabled( $child_disabled ); ?>>
												<span class="tracksies-toggle-slider"></span>
											</label>
										</div>
										<?php
										// Render grandchildren if they exist.
										if ( ! empty( $child['children'] ) ) :
											foreach ( $child['children'] as $grandchild_key => $grandchild ) :
												$gc_requirement     = $grandchild['requires'] ?? null;
												$gc_requirement_met = $grandchild['requirement_met'] ?? true;
												$gc_disabled        = ! $parent['enabled'] || ! $child['enabled'] || ! $gc_requirement_met;

												// Determine requirement label for grandchild.
												$gc_show_requirement_label = null;
												if ( ! $gc_requirement_met ) {
													if ( $gc_requirement ) {
														$gc_show_requirement_label = $features_manager->get_requirement_label( $gc_requirement );
													} else {
														$child_def = $features_manager->get_definition( $child_key );
														if ( $child_def && ! empty( $child_def['requires'] ) ) {
															$gc_show_requirement_label = $features_manager->get_requirement_label( $child_def['requires'] );
														} else {
															$parent_def = $features_manager->get_definition( $parent_key );
															if ( $parent_def && ! empty( $parent_def['requires'] ) ) {
																$gc_show_requirement_label = $features_manager->get_requirement_label( $parent_def['requires'] );
															}
														}
													}
												}
												?>
												<div class="module-feature-row module-feature-grandchild <?php echo esc_attr( ! $gc_requirement_met ? 'requirement-not-met' : '' ); ?> <?php echo esc_attr( ( ! $parent['enabled'] || ! $child['enabled'] ) ? 'tracksies-hidden' : '' ); ?>">
													<div class="module-feature-info">
														<strong><?php echo esc_html( $grandchild['label'] ); ?></strong>
														<?php if ( $gc_show_requirement_label ) : ?>
															<span class="module-feature-requirement">
																<i class="fa-solid fa-lock"></i>
																<?php echo esc_html( $gc_show_requirement_label ); ?>
															</span>
														<?php else : ?>
															<span class="module-feature-desc"><?php echo esc_html( $grandchild['description'] ); ?></span>
														<?php endif; ?>
													</div>
													<label class="tracksies-toggle tracksies-toggle-small">
														<input type="checkbox"
															   class="tracksies-feature-checkbox"
															   data-feature="<?php echo esc_attr( $grandchild_key ); ?>"
															   data-parent="<?php echo esc_attr( $child_key ); ?>"
															   <?php checked( $grandchild['enabled'] ); ?>
															   <?php disabled( $gc_disabled ); ?>>
														<span class="tracksies-toggle-slider"></span>
													</label>
												</div>
												<?php
											endforeach;
										endif;
										?>
									<?php endforeach; ?>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<!-- Non-module categories use simpler list style -->
				<?php foreach ( $cat_features as $parent_key => $parent ) : ?>
					<div class="tracksies-feature-group">
						<div class="tracksies-feature-toggle tracksies-feature-parent">
							<label class="tracksies-toggle">
								<input type="checkbox"
									   class="tracksies-feature-checkbox"
									   data-feature="<?php echo esc_attr( $parent_key ); ?>"
									   <?php checked( $parent['enabled'] ); ?>>
								<span class="tracksies-toggle-slider"></span>
							</label>
							<div class="tracksies-feature-info">
								<strong><?php echo esc_html( $parent['label'] ); ?></strong>
								<p><?php echo esc_html( $parent['description'] ); ?></p>
							</div>
						</div>

						<?php if ( ! empty( $parent['children'] ) ) : ?>
							<div class="tracksies-feature-children <?php echo esc_attr( $parent['enabled'] ? '' : 'tracksies-hidden' ); ?>">
								<?php foreach ( $parent['children'] as $child_key => $child ) : ?>
									<div class="tracksies-feature-toggle tracksies-feature-child">
										<label class="tracksies-toggle">
											<input type="checkbox"
												   class="tracksies-feature-checkbox"
												   data-feature="<?php echo esc_attr( $child_key ); ?>"
												   data-parent="<?php echo esc_attr( $parent_key ); ?>"
												   <?php checked( $child['enabled'] ); ?>
												   <?php disabled( ! $parent['enabled'] ); ?>>
											<span class="tracksies-toggle-slider"></span>
										</label>
										<div class="tracksies-feature-info">
											<strong><?php echo esc_html( $child['label'] ); ?></strong>
											<p><?php echo esc_html( $child['description'] ); ?></p>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php
			/**
			 * Fires after features in a category.
			 *
			 * @since 1.0.0
			 * @param string $cat_key Category key.
			 */
			do_action( 'tracksies_settings_after_category_features', $cat_key );
			?>
		</div>
	<?php endforeach; ?>

	<?php
	/**
	 * Fires after all features in settings.
	 *
	 * @since 1.0.0
	 */
	do_action( 'tracksies_settings_after_features' );
	?>
</div>
