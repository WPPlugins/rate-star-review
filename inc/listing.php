<?php
/** Server-rendered social summaries for content listings.
 * @package RateStarReview
 */
namespace VideoWhisper\RateStarReview;

if ( ! defined( 'ABSPATH' ) ) { exit; }

trait Listing {
	/** Enqueue before an AJAX listing loads, or while rendering an ordinary page. */
	public static function enqueue_listing_assets() {
		self::enqueueScripts( array( 'styles' => array( 'button', 'label' ), 'scripts' => array() ) );
		$base = plugin_dir_url( dirname( __FILE__ ) );
		wp_enqueue_style( 'vwrsr-listing', $base . 'scripts/listing.css', array(), '1.7.1' );
		wp_enqueue_script( 'vwrsr-listing', $base . 'scripts/listing.js', array(), '1.7.1', true );
	}

	/** Only public published items may expose summaries through the shared endpoint. */
	private static function listing_post( $post_id ) {
		$post = get_post( $post_id );
		return $post && is_post_publicly_viewable( $post ) && ! post_password_required( $post ) ? $post : false;
	}

	/** Reuse the provider's post-type, category and paid-vote configuration. */
	private static function listing_vote_policy( $post ) {
		$o = self::getOptions();
		$types = array_map( 'trim', explode( ',', (string) ( $o['vote_posts'] ?? '' ) ) );
		$cats = wp_get_post_categories( $post->ID );
		$allowed = in_array( $post->post_type, $types, true ) && (bool) array_intersect( $cats, self::categoryIDs( $o['voting_categories'] ?? '' ) );
		$paid = ! empty( $o['micropayments'] ) && class_exists( '\\VWpaidMembership' ) && (bool) array_intersect( $cats, self::categoryIDs( $o['paid_categories'] ?? '' ) );
		return array( 'allowed' => $allowed, 'paid' => $paid, 'retract' => (string) ( $o['retractVote'] ?? '0' ) );
	}

	/**
	 * Render cached metadata without per-card HTTP requests or voter identities.
	 * The content plugin remains responsible for authorizing its listing items.
	 * @param int   $post_id Public post ID.
	 * @param array $display Independent stars and likes switches.
	 * @return string Escaped HTML, or an empty string for unavailable items.
	 */
	public static function listing_summary( $post_id, $display = array() ) {
		$post = self::listing_post( absint( $post_id ) );
		if ( ! $post ) { return ''; }
		$stars = ! array_key_exists( 'stars', $display ) || ! empty( $display['stars'] );
		$likes = ! array_key_exists( 'likes', $display ) || ! empty( $display['likes'] );
		if ( ! $stars && ! $likes ) { return ''; }
		self::enqueue_listing_assets();
		$html = '';
		if ( $stars ) {
			$rating = get_post_meta( $post->ID, 'rateStarReview_rating', true );
			$count = get_post_meta( $post->ID, 'rateStarReview_ratingNumber', true );
			$rating = is_numeric( $rating ) && is_finite( (float) $rating ) ? max( 0, min( 1, (float) $rating ) ) : 0;
			$count = is_numeric( $count ) ? max( 0, (int) $count ) : 0;
			if ( $count > 0 ) {
				/* translators: 1: average rating on a five-star scale, 2: number of ratings. */
				$label = sprintf( _n( '%1$s out of 5 from %2$d rating', '%1$s out of 5 from %2$d ratings', $count, 'rate-star-review' ), number_format_i18n( $rating * 5, 1 ), $count );
				$html .= '<a class="vwrsr-listing-stars" href="' . esc_url( get_permalink( $post ) ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"><span aria-hidden="true">';
				for ( $n = 1; $n <= 5; ++$n ) { $html .= '<i class="star ' . ( $n <= round( $rating * 5 ) ? '' : 'outline ' ) . 'icon"></i>'; }
				$html .= '</span><span>' . esc_html( number_format_i18n( $rating * 5, 1 ) ) . ' (' . esc_html( number_format_i18n( $count ) ) . ')</span></a>';
			}
		}
		$policy = self::listing_vote_policy( $post );
		if ( $likes && $policy['allowed'] ) {
			$count = get_post_meta( $post->ID, 'rateStarReview_voteCount', true );
			$count = is_numeric( $count ) ? max( 0, (int) $count ) : 0;
			$voted = is_user_logged_in() && self::vote_user_has_entry( get_post_meta( $post->ID, 'rateStarReview_votes', true ), wp_get_current_user() );
			$can_retract = in_array( $policy['retract'], array( '1', '2' ), true );
			$label = $voted ? __( 'Liked', 'rate-star-review' ) : __( 'Like', 'rate-star-review' );
			if ( $policy['paid'] ) { $label = __( 'Paid vote on item page', 'rate-star-review' ); }
			/* translators: 1: like action or status, 2: number of likes. */
			$description = sprintf( _n( '%1$s — %2$d like', '%1$s — %2$d likes', $count, 'rate-star-review' ), $label, $count );
			$classes = 'ui mini compact button vwrsr-listing-like' . ( $voted ? ' active' : '' );
			if ( is_user_logged_in() && current_user_can( 'read' ) && ! $policy['paid'] && ( ! $voted || $can_retract ) ) {
				$html .= '<button type="button" class="' . esc_attr( $classes ) . '"' . ' aria-label="' . esc_attr( $description ) . '" title="' . esc_attr( $label ) . '" data-vwrsr-vote="' . ( $voted ? '2' : '1' ) . '" data-nonce="' . esc_attr( wp_create_nonce( self::vote_nonce_action( $post->ID ) ) ) . '" aria-pressed="' . ( $voted ? 'true' : 'false' ) . '">';
			} else {
				$html .= '<a class="' . esc_attr( $classes ) . '"' . ' aria-label="' . esc_attr( $description ) . '" title="' . esc_attr( $label ) . '" href="' . esc_url( get_permalink( $post ) ) . '">';
			}
			$html .= '<i class="thumbs up ' . ( $voted ? '' : 'outline ' ) . 'icon" aria-hidden="true"></i>' . ( $policy['paid'] ? '<i class="coins icon" aria-hidden="true"></i>' : '' ) . '<span class="vwrsr-listing-count" aria-hidden="true">' . esc_html( number_format_i18n( $count ) ) . '</span>';
			$html .= is_user_logged_in() && current_user_can( 'read' ) && ! $policy['paid'] && ( ! $voted || $can_retract ) ? '</button>' : '</a>';
		}
		if ( '' === $html ) { return ''; }
		return '<span class="vwrsr-listing" data-vwrsr-post="' . (int) $post->ID . '" data-stars="' . (int) $stars . '" data-likes="' . (int) $likes . '" data-endpoint="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-error="' . esc_attr__( 'Could not update. Open the item page to check your vote.', 'rate-star-review' ) . '">' . $html . '<span class="vwrsr-listing-status" role="status" aria-live="polite"></span></span>';
	}

	/** Read-only refresh after an explicit vote; never polls. */
	public static function listing_summary_request() {
		nocache_headers();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, public published metadata only; no user identities or data mutation.
		$id = isset( $_GET['post_id'] ) && is_string( $_GET['post_id'] ) && ctype_digit( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		if ( ! $id || ! self::listing_post( $id ) ) { wp_send_json_error( array(), 404 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Independent read-only presentation choices.
		$display = array( 'stars' => isset( $_GET['stars'] ) && '1' === $_GET['stars'], 'likes' => isset( $_GET['likes'] ) && '1' === $_GET['likes'] );
		wp_send_json_success( array( 'html' => self::listing_summary( $id, $display ) ) );
	}

	/** Free listing actions delegate to native voting; paid votes stay on the item page. */
	public static function listing_vote() {
		nocache_headers();
		$id = isset( $_POST['post_id'] ) && is_string( $_POST['post_id'] ) && ctype_digit( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$vote = isset( $_POST['vote'] ) && is_string( $_POST['vote'] ) && in_array( $_POST['vote'], array( '1', '2' ), true ) ? $_POST['vote'] : '';
		$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$post = $id ? self::listing_post( $id ) : false;
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! $post || ! $vote || ! current_user_can( 'read' ) || ! wp_verify_nonce( $nonce, self::vote_nonce_action( $id ) ) ) {
			wp_die( esc_html__( 'Vote unavailable. Open the item page.', 'rate-star-review' ), '', array( 'response' => 403 ) );
		}
		$policy = self::listing_vote_policy( $post );
		if ( ! $policy['allowed'] || $policy['paid'] || ( '2' === $vote && ! in_array( $policy['retract'], array( '1', '2' ), true ) ) ) {
			wp_die( esc_html__( 'Vote unavailable. Open the item page.', 'rate-star-review' ), '', array( 'response' => 403 ) );
		}
		$_GET = array( 'post_id' => (string) $id, 'id' => 'listing' . $id, 'vote' => $vote, '_wpnonce' => $nonce );
		self::vwrsr_vote();
	}
}
