<?php
/**
 * Review link proof of purchase, and who gets the Verified badge.
 *
 * Sarah, 14 Oct 2026: "yes fix both in 1.1.29". Free's product reviews post
 * through wp-comments-post.php, and WooCommerce then marked a review Verified
 * when the email TYPED into the form belonged to a buyer - so any guest who
 * typed a customer's address got the badge. Pro removed exactly that in
 * 891d6cff. The settled rule (trustie-review-links-and-verified-rules): a
 * product review is Verified only by the order's own review-email link, or
 * by signing in as an account that bought it. Never by what a form claims.
 *
 * Following a review email link leaves a signed cookie naming the order. The
 * cookie's name and signature match Pro's, so a store that moves to Pro keeps
 * its open links working.
 *
 * @package Trustie
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Cookie holding "order_id|urlencoded email|signature". Same name as Pro's. */
const TRUSTIE_REVIEW_LINK_COOKIE = 'trustie_review_link';

/**
 * Signature for an order and email. Same context string as Pro's.
 *
 * @param int    $order_id Order ID.
 * @param string $email    Billing email.
 * @return string
 */
function trustie_free_review_link_signature( $order_id, $email ) {
	return wp_hash( absint( $order_id ) . '|' . strtolower( (string) $email ) . '|trustie-review-link' );
}

/**
 * Remember the order a review email link came from.
 *
 * @param int    $order_id Order ID.
 * @param string $email    Billing email the link was sent to.
 */
function trustie_free_set_review_link_cookie( $order_id, $email ) {
	$order_id = absint( $order_id );
	if ( ! $order_id || '' === (string) $email ) {
		return;
	}

	$value = $order_id . '|' . rawurlencode( strtolower( (string) $email ) ) . '|' . trustie_free_review_link_signature( $order_id, $email );

	if ( ! headers_sent() ) {
		setcookie(
			TRUSTIE_REVIEW_LINK_COOKIE,
			$value,
			array(
				'expires'  => time() + 30 * 24 * 60 * 60,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
	$_COOKIE[ TRUSTIE_REVIEW_LINK_COOKIE ] = $value;
}

/**
 * The order a reviewer's email link came from, if it holds this product.
 *
 * @param int $product_id Product being reviewed.
 * @return int Order ID, or 0 when there is no valid link for this product.
 */
function trustie_free_review_link_order( $product_id ) {
	$product_id = absint( $product_id );
	if ( ! $product_id || empty( $_COOKIE[ TRUSTIE_REVIEW_LINK_COOKIE ] ) || ! function_exists( 'wc_get_order' ) ) {
		return 0;
	}

	$parts = explode( '|', (string) wp_unslash( $_COOKIE[ TRUSTIE_REVIEW_LINK_COOKIE ] ), 3 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Signature-checked below.
	if ( 3 !== count( $parts ) ) {
		return 0;
	}

	$order_id = absint( $parts[0] );
	$email    = strtolower( rawurldecode( $parts[1] ) );
	if ( ! $order_id || ! hash_equals( trustie_free_review_link_signature( $order_id, $email ), (string) $parts[2] ) ) {
		return 0;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order || strtolower( (string) $order->get_billing_email() ) !== $email ) {
		return 0;
	}

	foreach ( $order->get_items() as $item ) {
		if ( ! is_object( $item ) || ! method_exists( $item, 'get_product_id' ) ) {
			continue;
		}
		if ( $product_id === (int) $item->get_product_id() || ( method_exists( $item, 'get_variation_id' ) && $product_id === (int) $item->get_variation_id() ) ) {
			return $order_id;
		}
	}

	return 0;
}

/**
 * Decide Verified for a guest's product review, after WooCommerce has.
 *
 * WooCommerce (comment_post, priority 10) trusts the typed email for a
 * guest. For a guest, only the review email link counts. A signed-in
 * reviewer keeps WooCommerce's answer: that checks the account itself.
 *
 * @param int        $comment_id  Comment ID.
 * @param int|string $approved    Approval status.
 * @param array      $commentdata Comment data.
 */
function trustie_free_verify_guest_review( $comment_id, $approved = 0, $commentdata = array() ) {
	$commentdata = (array) $commentdata;
	if ( 'review' !== ( $commentdata['comment_type'] ?? '' ) ) {
		return;
	}
	if ( ! empty( $commentdata['user_id'] ) ) {
		return;
	}

	$product_id = absint( $commentdata['comment_post_ID'] ?? 0 );
	if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
		return;
	}

	update_comment_meta( $comment_id, 'verified', trustie_free_review_link_order( $product_id ) > 0 ? 1 : 0 );
}
add_action( 'comment_post', 'trustie_free_verify_guest_review', 20, 3 );

/**
 * Review email links and the stars point at #reviews, which sits in
 * Trustie's own product tab - one WooCommerce never opens for that link. A
 * small script opens it and scrolls there.
 */
function trustie_free_enqueue_review_anchor_script() {
	wp_enqueue_script(
		'trustie-review-anchor',
		TRUSTIE_PLUGIN_URL . 'assets/js/review-anchor.js',
		array(),
		TRUSTIE_VERSION,
		true
	);
}
