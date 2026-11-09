<?php
/** Optional public-text translation adapters. @package RateStarReview */
namespace VideoWhisper\RateStarReview;
defined( 'ABSPATH' ) || exit;

trait Translations {
	private static $translation_context = '';
	private static function translation_options() {
		wp_cache_delete( 'VWrateStarReview', 'options' ); wp_cache_delete( 'alloptions', 'options' );
		return self::getOptions();
	}
	public static function translation_providers( $providers ) {
		$base = array( 'plugin' => 'rate-star-review', 'format' => 'plain', 'contract' => 1 );
		$providers['rate-star-reviews'] = $base + array( 'label' => __( 'Public reviews', 'rate-star-review' ), 'scope' => 'user', 'source' => array( __CLASS__, 'translation_source' ), 'permission' => array( __CLASS__, 'translation_permission' ) );
		$providers['rate-star-messages'] = $base + array( 'label' => __( 'Public review messages', 'rate-star-review' ), 'scope' => 'site', 'source' => array( __CLASS__, 'translation_message_source' ), 'permission' => static function () { return current_user_can( 'manage_options' ); } );
		return $providers;
	}
	public static function translation_languages() {
		$rows = apply_filters( 'vwml_available_languages_v1', array(), 'writing' ); $valid = array();
		foreach ( is_array( $rows ) ? array_slice( $rows, 0, 100, true ) : array() as $locale => $row ) {
			if ( is_string( $locale ) && preg_match( '/^[a-z]{2,8}(?:-[A-Za-z0-9]{2,8})*$/D', $locale ) && is_array( $row ) && is_string( $row['native_name'] ?? null ) ) { $valid[ $locale ] = $row; }
		}
		return $valid;
	}
	private static function translation_default_language() {
		foreach ( self::translation_languages() as $locale => $row ) { if ( ! empty( $row['is_source'] ) ) { return $locale; } }
		return '';
	}
	private static function translation_source_language( $id ) {
		$value = get_post_meta( $id, 'vwrsr_source_locale', true );
		return is_string( $value ) && '' !== $value ? $value : self::translation_default_language();
	}
	/** Only published reviews of an ordinary public Post/Page are registered. */
	public static function translation_source( $key ) {
		if ( ! class_exists( 'VWML_Texts' ) || ! method_exists( 'VWML_Texts', 'public_page' ) || ! is_string( $key ) || ! preg_match( '/^(title|body):([1-9][0-9]{0,9})$/D', $key, $m ) ) { return null; }
		clean_post_cache( (int) $m[2] );
		$post = get_post( (int) $m[2] ); $o = self::translation_options();
		if ( ! $post || $post->post_type !== ( $o['custom_post'] ?? 'review' ) || 'publish' !== $post->post_status || '' !== $post->post_password || (int) $post->post_author < 1 ) { return null; }
		$parent_id = get_post_meta( $post->ID, 'post_id', true ); $content_id = get_post_meta( $post->ID, 'content_id', true ); $type = get_post_meta( $post->ID, 'content_type', true );
		if ( ! is_string( $parent_id ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $parent_id ) || $content_id !== $parent_id || ! in_array( $type, array( 'post', 'page' ), true ) ) { return null; }
		$parent = get_post( (int) $parent_id );
		if ( ! $parent || $parent->post_type !== $type || ! \VWML_Texts::public_page( $parent ) || true !== apply_filters( 'vwrsr_public_review_text_allowed_v1', true, $post, $parent ) ) { return null; }
		return array( 'text' => 'title' === $m[1] ? $post->post_title : wp_strip_all_tags( $post->post_content ), 'owner_id' => (int) $post->post_author, 'source_locale' => self::translation_source_language( $post->ID ), 'label' => 'title' === $m[1] ? __( 'Review heading', 'rate-star-review' ) : __( 'Review text', 'rate-star-review' ) );
	}
	public static function translation_permission( $operation, $key, $source, $admin ) {
		$fresh = self::translation_source( $key );
		if ( ! $fresh || $fresh['owner_id'] !== $source['owner_id'] ) { return false; }
		if ( $admin ) { $id = (int) substr( $key, strpos( $key, ':' ) + 1 ); return current_user_can( 'manage_options' ) && current_user_can( 'edit_post', $id ); }
		return get_current_user_id() === $source['owner_id'] && self::review_user_allowed( wp_get_current_user(), self::getOptions() ) && ( 'publish' !== $operation || 'publish' === self::review_submission_status( self::getOptions() ) );
	}
	public static function translation_message_source( $key ) {
		if ( 'empty' !== $key ) { return null; }
		$o = self::translation_options(); $text = $o['review_empty_message'] ?? '';
		$text = is_string( $text ) && '' !== trim( $text ) ? sanitize_text_field( mb_substr( $text, 0, 500 ) ) : 'No reviews, yet.';
		return array( 'text' => $text, 'owner_id' => 0, 'source_locale' => self::translation_default_language(), 'label' => __( 'Empty review list message', 'rate-star-review' ) );
	}
	private static function translation_output( $text, $provider, $key ) {
		return apply_filters( 'vwml_translate_text_v1', $text, $provider, $key, '', '', array( 'public_page' => self::$translation_context ) );
	}
	public static function translation_empty_message() {
		$s = self::translation_message_source( 'empty' );
		$text = self::translation_output( $s['text'], 'rate-star-messages', 'empty' );
		return 'No reviews, yet.' === $text ? __( 'No reviews, yet.', 'rate-star-review' ) : $text;
	}
	/** Request values select public output only; Free verifies the current published page. */
	public static function translation_read_context() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only signed public output hint; never used as permission or ownership.
		$proof = isset( $_GET['vwml_context'] ) && is_string( $_GET['vwml_context'] ) ? wp_unslash( $_GET['vwml_context'] ) : '';
		self::$translation_context = strlen( $proof ) <= 1024 ? $proof : '';
	}
	private static function translation_language_field( $id = 0 ) {
		$choices = self::translation_languages(); if ( ! $choices ) { return ''; }
		$selected = $id ? self::translation_source_language( $id ) : '';
		if ( ! $selected && class_exists( 'VWML_Texts' ) && method_exists( 'VWML_Texts', 'context_locale' ) ) { $selected = \VWML_Texts::context_locale( self::$translation_context ); }
		if ( ! $selected ) { $selected = apply_filters( 'vwml_writing_language_v1', '' ); }
		$html = '<div class="field"><label for="reviewLanguage">' . esc_html__( 'Writing language', 'rate-star-review' ) . '</label><select id="reviewLanguage">';
		if ( $selected && ! isset( $choices[ $selected ] ) ) { $html .= '<option value="' . esc_attr( $selected ) . '" selected>' . esc_html( $selected ) . '</option>'; }
		foreach ( $choices as $locale => $row ) { $html .= '<option value="' . esc_attr( $locale ) . '" ' . selected( $locale, $selected, false ) . '>' . esc_html( $row['native_name'] ) . '</option>'; }
		return $html . '</select></div>';
	}
	public static function translation_validate_language( $value, $existing_id = 0 ) {
		$previous = $existing_id ? self::translation_source_language( $existing_id ) : self::translation_default_language();
		if ( null === $value ) { return $previous; }
		return is_string( $value ) && strlen( $value ) <= 35 && ( $value === $previous || isset( self::translation_languages()[ $value ] ) ) ? $value : new \WP_Error( 'vwrsr_language', __( 'Choose an available writing language.', 'rate-star-review' ) );
	}
}
