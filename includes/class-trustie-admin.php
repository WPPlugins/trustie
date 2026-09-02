<?php
/**
 * Reviews Admin List for Trustie (FREE).
 *
 * Displays all reviews with approve/reject functionality.
 *
 * @package Trustie
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Trustie_Admin' ) ) {
	return;
}

/**
 * Trustie Admin class.
 */
class Trustie_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var Trustie_Admin
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Trustie_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 25 );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu() {
		// Add "All Reviews" as submenu under Trustie menu.
		// Works both standalone and with Woo active.
		add_submenu_page(
			'trustie',
			__( 'All Reviews', 'trustie' ),
			__( 'All Reviews', 'trustie' ),
			'moderate_comments',
			'trustie-all-reviews',
			array( $this, 'render_reviews_page' )
		);
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_styles( $hook ) {
		if ( 'trustie_page_trustie-all-reviews' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'trustie-admin',
			TRUSTIE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			TRUSTIE_VERSION
		);
	}

	/**
	 * Handle approve/reject actions.
	 */
	public function handle_actions() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below per action.
		if ( ! isset( $_GET['page'] ) || 'trustie-all-reviews' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}

		// Handle approve action.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified on next line.
		if ( isset( $_GET['action'] ) && 'approve' === sanitize_key( wp_unslash( $_GET['action'] ) ) && isset( $_GET['review_id'] ) ) {
			check_admin_referer( 'trustie_approve_review_' . absint( wp_unslash( $_GET['review_id'] ) ) );

			$comment_id = absint( wp_unslash( $_GET['review_id'] ) );
			wp_set_comment_status( $comment_id, 'approve' );

			if ( class_exists( 'Tracksies_Debug' ) ) {
				Tracksies_Debug::info( 'trustie', 'Review approved from admin: #' . $comment_id, array(
					'review_id' => $comment_id,
					'by_user'   => get_current_user_id(),
				) );
			}

			wp_safe_redirect( add_query_arg( array(
				'page'    => 'trustie-all-reviews',
				'message' => 'approved',
			), admin_url( 'admin.php' ) ) );
			exit;
		}

		// Handle reject action.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified on next line.
		if ( isset( $_GET['action'] ) && 'reject' === sanitize_key( wp_unslash( $_GET['action'] ) ) && isset( $_GET['review_id'] ) ) {
			check_admin_referer( 'trustie_reject_review_' . absint( wp_unslash( $_GET['review_id'] ) ) );

			$comment_id = absint( wp_unslash( $_GET['review_id'] ) );
			wp_set_comment_status( $comment_id, 'trash' );

			if ( class_exists( 'Tracksies_Debug' ) ) {
				Tracksies_Debug::info( 'trustie', 'Review rejected (trashed) from admin: #' . $comment_id, array(
					'review_id' => $comment_id,
					'by_user'   => get_current_user_id(),
				) );
			}

			wp_safe_redirect( add_query_arg( array(
				'page'    => 'trustie-all-reviews',
				'message' => 'rejected',
			), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	/**
	 * Render reviews page.
	 */
	public function render_reviews_page() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'trustie' ) );
		}

		// Get current filter.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No action, display-only filter.
		$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

		// Get counts.
		$counts = $this->get_review_counts();

		// Get reviews.
		$reviews = $this->get_reviews( $status_filter );

		// Show messages.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No action, display-only message.
		if ( isset( $_GET['message'] ) ) {
			$message = sanitize_key( wp_unslash( $_GET['message'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No action, display-only message.
			if ( 'approved' === $message ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Review approved.', 'trustie' ) . '</p></div>';
			} elseif ( 'rejected' === $message ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Review rejected.', 'trustie' ) . '</p></div>';
			}
		}
		?>
		<div class="wrap trustie-reviews-admin">
			<h1><?php esc_html_e( 'All Reviews', 'trustie' ); ?></h1>

			<!-- Status filters -->
			<ul class="subsubsub">
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustie-all-reviews' ) ); ?>"
					   class="<?php echo 'all' === $status_filter ? 'current' : ''; ?>">
						<?php esc_html_e( 'All', 'trustie' ); ?>
						<span class="count">(<?php echo esc_html( $counts['all'] ); ?>)</span>
					</a> |
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustie-all-reviews&status=pending' ) ); ?>"
					   class="<?php echo 'pending' === $status_filter ? 'current' : ''; ?>">
						<?php esc_html_e( 'Pending', 'trustie' ); ?>
						<span class="count">(<?php echo esc_html( $counts['pending'] ); ?>)</span>
					</a> |
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustie-all-reviews&status=approved' ) ); ?>"
					   class="<?php echo 'approved' === $status_filter ? 'current' : ''; ?>">
						<?php esc_html_e( 'Approved', 'trustie' ); ?>
						<span class="count">(<?php echo esc_html( $counts['approved'] ); ?>)</span>
					</a> |
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=trustie-all-reviews&status=rejected' ) ); ?>"
					   class="<?php echo 'rejected' === $status_filter ? 'current' : ''; ?>">
						<?php esc_html_e( 'Rejected', 'trustie' ); ?>
						<span class="count">(<?php echo esc_html( $counts['rejected'] ); ?>)</span>
					</a>
				</li>
			</ul>

			<table class="wp-list-table widefat fixed striped trustie-reviews-table">
				<thead>
					<tr>
						<th scope="col" class="column-rating"><?php esc_html_e( 'Rating', 'trustie' ); ?></th>
						<th scope="col" class="column-review"><?php esc_html_e( 'Review', 'trustie' ); ?></th>
						<th scope="col" class="column-product"><?php esc_html_e( 'Product', 'trustie' ); ?></th>
						<th scope="col" class="column-date"><?php esc_html_e( 'Date', 'trustie' ); ?></th>
						<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'trustie' ); ?></th>
						<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'trustie' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $reviews ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'No reviews found.', 'trustie' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $reviews as $review ) : ?>
							<?php $this->render_review_row( $review ); ?>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Get review counts by status.
	 *
	 * @return array Counts array.
	 */
	private function get_review_counts() {
		global $wpdb;

		$counts = array(
			'all'      => 0,
			'pending'  => 0,
			'approved' => 0,
			'rejected' => 0,
		);

		// Get all product IDs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only count query.
		$product_ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
		);

		if ( empty( $product_ids ) ) {
			return $counts;
		}

		$product_ids_placeholder = implode( ',', array_map( 'absint', $product_ids ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Admin-only count queries; $product_ids_placeholder is built from absint() sanitized IDs.

		// Count approved.
		$counts['approved'] = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			 WHERE comment_post_ID IN ({$product_ids_placeholder})
			 AND comment_type = 'review'
			 AND comment_approved = '1'"
		);

		// Count pending.
		$counts['pending'] = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			 WHERE comment_post_ID IN ({$product_ids_placeholder})
			 AND comment_type = 'review'
			 AND comment_approved = '0'"
		);

		// Count rejected (trash).
		$counts['rejected'] = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->comments}
			 WHERE comment_post_ID IN ({$product_ids_placeholder})
			 AND comment_type = 'review'
			 AND comment_approved = 'trash'"
		);

		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$counts['all'] = $counts['approved'] + $counts['pending'] + $counts['rejected'];

		return $counts;
	}

	/**
	 * Get reviews by status.
	 *
	 * @param string $status Status filter.
	 * @return array Reviews array.
	 */
	private function get_reviews( $status = 'all' ) {
		$args = array(
			'post_type' => 'product',
			'type'      => 'review',
			'number'    => 50,
			'orderby'   => 'comment_date_gmt',
			'order'     => 'DESC',
		);

		switch ( $status ) {
			case 'pending':
				$args['status'] = 'hold';
				break;
			case 'approved':
				$args['status'] = 'approve';
				break;
			case 'rejected':
				$args['status'] = 'trash';
				break;
			default:
				$args['status'] = array( 'approve', 'hold', 'trash' );
				break;
		}

		return get_comments( $args );
	}

	/**
	 * Render a single review row.
	 *
	 * @param WP_Comment $review Review object.
	 */
	private function render_review_row( $review ) {
		$rating      = get_comment_meta( $review->comment_ID, 'rating', true );
		$verified    = get_comment_meta( $review->comment_ID, 'verified', true );
		$product     = wc_get_product( $review->comment_post_ID );
		$product_name = $product ? $product->get_name() : __( 'Unknown Product', 'trustie' );
		$product_url = $product ? get_edit_post_link( $product->get_id() ) : '#';

		// Determine status.
		$status = 'approved';
		$status_label = __( 'Approved', 'trustie' );
		$status_class = 'status-approved';

		if ( '0' === $review->comment_approved ) {
			$status = 'pending';
			$status_label = __( 'Pending', 'trustie' );
			$status_class = 'status-pending';
		} elseif ( 'trash' === $review->comment_approved ) {
			$status = 'rejected';
			$status_label = __( 'Rejected', 'trustie' );
			$status_class = 'status-rejected';
		}

		// Build action URLs.
		$approve_url = wp_nonce_url(
			admin_url( 'admin.php?page=trustie-all-reviews&action=approve&review_id=' . $review->comment_ID ),
			'trustie_approve_review_' . $review->comment_ID
		);
		$reject_url = wp_nonce_url(
			admin_url( 'admin.php?page=trustie-all-reviews&action=reject&review_id=' . $review->comment_ID ),
			'trustie_reject_review_' . $review->comment_ID
		);

		$settings = trustie_get_settings();
		$star_color  = $settings['star_color'];
		$empty_color = $settings['star_empty_color'];
		?>
		<tr class="review-row <?php echo esc_attr( $status_class ); ?>">
			<td class="column-rating">
				<span class="review-stars" style="color: <?php echo esc_attr( $star_color ); ?>;">
					<?php
					for ( $i = 1; $i <= 5; $i++ ) {
						if ( $i <= $rating ) {
							echo '<i class="dashicons dashicons-star-filled"></i>';
						} else {
							echo '<i class="dashicons dashicons-star-empty" style="color: ' . esc_attr( $empty_color ) . ';"></i>';
						}
					}
					?>
				</span>
			</td>
			<td class="column-review">
				<div class="review-author">
					<strong><?php echo esc_html( $review->comment_author ); ?></strong>
					<?php if ( $verified ) : ?>
						<span class="verified-badge" title="<?php esc_attr_e( 'Verified purchase', 'trustie' ); ?>">&#10003;</span>
					<?php endif; ?>
				</div>
				<div class="review-content">
					<?php echo esc_html( wp_trim_words( $review->comment_content, 30 ) ); ?>
				</div>
			</td>
			<td class="column-product">
				<a href="<?php echo esc_url( $product_url ); ?>"><?php echo esc_html( $product_name ); ?></a>
			</td>
			<td class="column-date">
				<?php echo esc_html( get_comment_date( get_option( 'date_format' ), $review ) ); ?>
			</td>
			<td class="column-status">
				<span class="status-badge <?php echo esc_attr( $status_class ); ?>">
					<?php echo esc_html( $status_label ); ?>
				</span>
			</td>
			<td class="column-actions">
				<?php if ( 'pending' === $status || 'rejected' === $status ) : ?>
					<a href="<?php echo esc_url( $approve_url ); ?>" class="button button-small button-primary">
						<?php esc_html_e( 'Approve', 'trustie' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( 'pending' === $status || 'approved' === $status ) : ?>
					<a href="<?php echo esc_url( $reject_url ); ?>" class="button button-small">
						<?php esc_html_e( 'Reject', 'trustie' ); ?>
					</a>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
}
