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
		<span><?php esc_html_e( 'Turn off features you don\'t use. Like switching off a light in an empty room, every little bit helps your site run more efficiently.', 'tracksies' ); ?></span>
	</div>

	<?php if ( count( $available_categories ) > 1 ) : ?>
	<!-- Sub-tab Navigation (only show if multiple categories) -->
	<div class="tracksies-subtab-nav">
		<?php foreach ( $available_categories as $cat_key => $cat_info ) : ?>
			<a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'features', 'subtab' => $cat_key ) ) ); ?>"
			   class="tracksies-subtab <?php
		   // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string.
		   echo $current_subtab === $cat_key ? 'active' : ''; ?>"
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
		<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string. ?>
		<div class="tracksies-subtab-content <?php echo $is_active ? 'active' : ''; ?>"
		     data-subtab="<?php echo esc_attr( $cat_key ); ?>"
		     style="<?php
		     // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded style string.
		     echo $is_active ? '' : 'display: none;'; ?>">
			<p class="description">
				<?php echo esc_html( $cat_info['description'] ); ?>
			</p>

			<?php if ( empty( $cat_features ) ) : ?>
				<div class="tracksies-empty-state">
					<i class="fa-solid <?php echo esc_attr( $cat_info['icon'] ); ?> fa-2x"></i>
					<p><?php esc_html_e( 'No features available in this category yet.', 'tracksies' ); ?></p>
				</div>
			<?php elseif ( 'modules' === $cat_key ) : ?>
				<!-- Modules as plugin tiles -->
				<div class="tracksies-module-tiles">
					<?php foreach ( $cat_features as $parent_key => $parent ) : ?>
						<?php
						// Read icon and color from the feature definition (registered by each plugin).
						// Fall back to string-based detection for backward compatibility.
						$parent_def = $features_manager->get_definition( $parent_key );
						$tile_icon  = $parent_def['icon'] ?? null;
						$tile_color = $parent_def['color'] ?? null;

						if ( ! $tile_icon || ! $tile_color ) {
							// Backward compat: detect from key if not registered.
							$tile_icon  = $tile_icon ?? 'fa-puzzle-piece';
							$tile_color = $tile_color ?? '#666';
							if ( strpos( $parent_key, 'woo' ) !== false || strpos( $parent_key, 'hq' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-cart-shopping';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#3E7CB1';
							} elseif ( strpos( $parent_key, 'trustie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-star';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#F4AF30';
							} elseif ( strpos( $parent_key, 'packsie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-gift';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#deb6d8';
							} elseif ( strpos( $parent_key, 'pipeline' ) !== false || strpos( $parent_key, 'pipesie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-flag';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#7EB77F';
							} elseif ( strpos( $parent_key, 'squizzie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-chart-pie';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#BB528A';
							} elseif ( strpos( $parent_key, 'perkie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-heart';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#E7722F';
							} elseif ( strpos( $parent_key, 'linksie' ) !== false ) {
								$tile_icon  = $tile_icon !== 'fa-puzzle-piece' ? $tile_icon : 'fa-arrow-up-right-from-square';
								$tile_color = $tile_color !== '#666' ? $tile_color : '#2AA9A9';
							}
						}
						?>
						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string. ?>
						<div class="tracksies-module-tile <?php echo $parent['enabled'] ? 'is-enabled' : 'is-disabled'; ?>"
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
								// Get feature groups from the registration API (plugins register their own).
								// Falls back to null which triggers the flat list rendering below.
								$module_groups = method_exists( $features_manager, 'get_feature_groups' )
									? $features_manager->get_feature_groups( $parent_key )
									: null;
								?>
								<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string. ?>
								<div class="module-tile-features <?php echo $parent['enabled'] ? '' : 'tracksies-hidden'; ?>">
									<?php if ( $module_groups ) : ?>
										<?php foreach ( $module_groups as $group_key => $group ) : ?>
											<?php
											// Get features in this group — match direct children and grandchildren.
											$group_features = array();
											foreach ( $group['features'] as $feature_key ) {
												// Check direct children first.
												if ( isset( $parent['children'][ $feature_key ] ) ) {
													$group_features[ $feature_key ] = $parent['children'][ $feature_key ];
												} else {
													// Check grandchildren (nested inside direct children).
													foreach ( $parent['children'] as $child_key => $child_data ) {
														if ( isset( $child_data['children'][ $feature_key ] ) ) {
															$group_features[ $feature_key ] = $child_data['children'][ $feature_key ];
															break;
														}
													}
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
														<div class="module-feature-row <?php echo ! $child_requirement_met ? 'requirement-not-met' : ''; ?>">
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
																<div class="module-feature-row module-feature-grandchild <?php echo ( ! $parent['enabled'] || ! $child['enabled'] ) ? 'tracksies-hidden' : ''; ?>">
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
										<div class="module-feature-row <?php echo ! $child_requirement_met ? 'requirement-not-met' : ''; ?>">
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
												<div class="module-feature-row module-feature-grandchild <?php echo ! $gc_requirement_met ? 'requirement-not-met' : ''; ?> <?php echo ( ! $parent['enabled'] || ! $child['enabled'] ) ? 'tracksies-hidden' : ''; ?>">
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
							<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded class string. ?>
							<div class="tracksies-feature-children <?php echo $parent['enabled'] ? '' : 'tracksies-hidden'; ?>">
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

<style>
/* Features Notice */
.tracksies-features-notice {
	display: flex;
	align-items: center;
	gap: 12px;
	padding: 12px 16px;
	background: linear-gradient(135deg, #fef9e7 0%, #fef3c7 100%);
	border: 1px solid #f59e0b;
	border-radius: 8px;
	margin-bottom: 20px;
	color: #92400e;
	font-size: 13px;
}

.tracksies-features-notice i {
	color: #f59e0b;
	font-size: 16px;
	flex-shrink: 0;
}

/* Module Tiles (for Modules category) */
.tracksies-module-tiles {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
	gap: 20px;
}
.tracksies-module-tile {
	background: #fff;
	border: 1px solid #ddd;
	border-radius: 8px;
	overflow: hidden;
	transition: box-shadow 0.2s, border-color 0.2s;
}
.tracksies-module-tile:hover {
	box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.tracksies-module-tile.is-enabled {
	border-left: 4px solid var(--tile-color, #0073aa);
}
.tracksies-module-tile.is-disabled {
	opacity: 0.7;
}
.module-tile-header {
	display: flex;
	align-items: flex-start;
	gap: 15px;
	padding: 20px;
	background: linear-gradient(135deg, #fafafa 0%, #f5f5f5 100%);
	border-bottom: 1px solid #eee;
}
.module-tile-icon {
	width: 48px;
	height: 48px;
	border-radius: 10px;
	background: var(--tile-color, #0073aa);
	color: #fff;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 20px;
	flex-shrink: 0;
}
.module-tile-info {
	flex: 1;
	min-width: 0;
}
.module-tile-info h3 {
	margin: 0 0 5px 0;
	font-size: 15px;
	font-weight: 600;
	color: #1d2327;
}
.module-tile-info p {
	margin: 0;
	font-size: 12px;
	color: #646970;
	line-height: 1.4;
}
.module-master-toggle {
	flex-shrink: 0;
}
.module-tile-features {
	padding: 0;
}
.module-feature-row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 15px;
	padding: 12px 20px;
	border-bottom: 1px solid #f0f0f0;
}
.module-feature-row:last-child {
	border-bottom: none;
}
.module-feature-row:hover {
	background: #fafafa;
}
.module-feature-info {
	flex: 1;
	min-width: 0;
}
.module-feature-info strong {
	display: block;
	font-size: 13px;
	font-weight: 500;
	color: #1d2327;
	margin-bottom: 2px;
}
.module-feature-desc {
	font-size: 11px;
	color: #888;
	display: block;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.tracksies-toggle-small {
	width: 36px;
	height: 20px;
}
.tracksies-toggle-small .tracksies-toggle-slider:before {
	height: 14px;
	width: 14px;
}
.tracksies-toggle-small input:checked + .tracksies-toggle-slider:before {
	transform: translateX(16px);
}
/* Grandchild feature rows (indented) */
.module-feature-grandchild {
	padding-left: 40px !important;
}
.module-feature-grandchild .module-feature-info strong::before {
	content: '\2514  ';
	color: #999;
}
/* Requirement not met styling */
.module-feature-row.requirement-not-met {
	opacity: 0.7;
	background: #f9f9f9;
}
.module-feature-requirement {
	display: inline-flex;
	align-items: center;
	gap: 5px;
	font-size: 11px;
	color: #b54;
	background: #fef0f0;
	padding: 2px 8px;
	border-radius: 3px;
	margin-left: 8px;
}
/* Accordion Feature Groups */
.module-feature-group {
	border-bottom: 1px solid #eee;
}
.module-feature-group:last-child {
	border-bottom: none;
}
.module-feature-group-header {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 14px 20px;
	background: #f8f9fa;
	cursor: pointer;
	user-select: none;
	transition: background 0.15s;
}
.module-feature-group-header:hover {
	background: #f0f2f4;
}
.module-feature-group-header i:first-child {
	color: var(--tile-color, #666);
	font-size: 14px;
	width: 20px;
	text-align: center;
}
.module-feature-group-header span:first-of-type {
	flex: 1;
	font-weight: 500;
	font-size: 13px;
	color: #1d2327;
}
.module-feature-group-header .group-count {
	background: #e0e0e0;
	color: #666;
	font-size: 11px;
	padding: 2px 8px;
	border-radius: 10px;
	font-weight: 500;
}
.module-feature-group-header .group-toggle-icon {
	color: #999;
	font-size: 12px;
	transition: transform 0.2s;
}
.module-feature-group.is-collapsed .group-toggle-icon {
	transform: rotate(-90deg);
}
.module-feature-group-content {
	display: block;
}
.module-feature-group.is-collapsed .module-feature-group-content {
	display: none;
}
.module-feature-requirement i {
	font-size: 10px;
}
/* Empty state */
.tracksies-empty-state {
	text-align: center;
	padding: 40px 20px;
	color: #666;
}
.tracksies-empty-state i {
	color: #ddd;
	margin-bottom: 15px;
}
/* Sub-tab navigation */
.tracksies-subtab-nav {
	display: flex;
	gap: 5px;
	margin-bottom: 20px;
	border-bottom: 1px solid #ddd;
	padding-bottom: 0;
}
.tracksies-subtab {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	padding: 10px 15px;
	color: #646970;
	text-decoration: none;
	border-bottom: 2px solid transparent;
	margin-bottom: -1px;
	transition: all 0.2s;
}
.tracksies-subtab:hover {
	color: #2271b1;
}
.tracksies-subtab.active {
	color: #1d2327;
	border-bottom-color: #2271b1;
	font-weight: 500;
}
.tracksies-subtab i {
	font-size: 14px;
}
@media (max-width: 900px) {
	.tracksies-module-tiles {
		grid-template-columns: 1fr;
	}
}
</style>

<script>
jQuery(document).ready(function($) {
	// Sub-tab navigation.
	$('.tracksies-subtab').on('click', function(e) {
		e.preventDefault();
		var subtab = $(this).data('subtab');

		$('.tracksies-subtab').removeClass('active');
		$(this).addClass('active');

		$('.tracksies-subtab-content').removeClass('active').hide();
		$('.tracksies-subtab-content[data-subtab="' + subtab + '"]').addClass('active').show();

		var url = new URL(window.location.href);
		url.searchParams.set('subtab', subtab);
		history.pushState({}, '', url);
	});

	// Accordion group toggle.
	$('.module-feature-group-header').on('click', function() {
		var $group = $(this).closest('.module-feature-group');
		$group.toggleClass('is-collapsed');
	});

	// Keyboard support for accordion.
	$('.module-feature-group-header').on('keydown', function(e) {
		if (e.key === 'Enter' || e.key === ' ') {
			e.preventDefault();
			$(this).trigger('click');
		}
	});

	// Feature toggle handler.
	// Safety guard: only bind once even if multiple plugins try to load this script.
	if (window.tracksiesFeatureHandlerBound) {
		return;
	}
	window.tracksiesFeatureHandlerBound = true;

	$('.tracksies-feature-checkbox').on('change', function() {
		var $checkbox = $(this);
		var feature = $checkbox.data('feature');
		var enabled = $checkbox.is(':checked');
		var parentFeature = $checkbox.data('parent');

		// Disable while saving.
		$checkbox.prop('disabled', true);

		// Handle parent toggle - show/hide children.
		if (!parentFeature) {
			// Regular feature groups.
			var $group = $checkbox.closest('.tracksies-feature-group');
			if ($group.length) {
				var $children = $group.find('.tracksies-feature-children');
				if (enabled) {
					$children.removeClass('tracksies-hidden');
					$children.find('input').prop('disabled', false);
				} else {
					$children.addClass('tracksies-hidden');
					$children.find('input').prop('checked', false).prop('disabled', true);
				}
			}

			// Module tiles.
			var $tile = $checkbox.closest('.tracksies-module-tile');
			if ($tile.length) {
				var $tileFeatures = $tile.find('.module-tile-features');
				if (enabled) {
					$tile.removeClass('is-disabled').addClass('is-enabled');
					$tileFeatures.removeClass('tracksies-hidden');
					$tileFeatures.find('input').prop('disabled', false);
				} else {
					$tile.removeClass('is-enabled').addClass('is-disabled');
					$tileFeatures.addClass('tracksies-hidden');
					$tileFeatures.find('input').prop('checked', false).prop('disabled', true);
				}
			}
		}

		// Handle mid-level parent toggle (e.g. woo.badges has children like woo.badges.commitment).
		// Find grandchild rows whose data-parent matches this feature.
		var $grandchildren = $('.module-feature-grandchild').filter(function() {
			return $(this).find('input').data('parent') === feature;
		});
		if ($grandchildren.length) {
			if (enabled) {
				$grandchildren.removeClass('tracksies-hidden');
				$grandchildren.find('input').prop('disabled', false);
			} else {
				$grandchildren.addClass('tracksies-hidden');
				$grandchildren.find('input').prop('checked', false).prop('disabled', true);
			}
		}

		// Save via AJAX.
		$.post(ajaxurl, {
			action: 'tracksies_toggle_feature',
			nonce: '<?php echo esc_js( wp_create_nonce( 'tracksies_admin' ) ); ?>',
			feature: feature,
			enabled: enabled ? 1 : 0
		}).done(function(response) {
			$checkbox.prop('disabled', false);
			// Apply child states from server (handles default restoration on parent enable).
			if (response.success && response.data && response.data.child_states) {
				$.each(response.data.child_states, function(childFeature, childEnabled) {
					var $child = $('input[data-feature="' + childFeature + '"]');
					if ($child.length) {
						$child.prop('checked', childEnabled);
					}
				});
			}
		}).fail(function() {
			// Revert on error.
			$checkbox.prop('checked', !enabled).prop('disabled', false);
			alert('<?php echo esc_js( __( 'An error occurred. Please try again.', 'tracksies' ) ); ?>');
		});
	});
});
</script>
