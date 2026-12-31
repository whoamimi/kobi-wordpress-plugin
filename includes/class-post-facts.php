<?php
/**
 * Reliability facts about a post, read from the post itself.
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

use WP_HTML_Tag_Processor;

defined( 'ABSPATH' ) || exit;

/**
 * What a reader can use to judge a post: how AI was used, the sources, and how current it is.
 *
 * Like the Kobi service, this reports the record and says when something is missing. It does not guess whether
 * AI wrote the text, check the sources, or give a score. Nothing leaves the site.
 */
class Post_Facts {

	const AI_META    = '_kobi_ai_use';
	const POST_TYPES = array( 'post', 'page' );
	const NONCE      = 'kobi_ai_use_nonce';

	/**
	 * Registers the author's statement about AI use, and where to edit it.
	 */
	public static function register() {
		foreach ( self::POST_TYPES as $type ) {
			register_post_meta(
				$type,
				self::AI_META,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'sanitize_callback' => array( __CLASS__, 'sanitize_ai_use' ),
					'auth_callback'     => static function ( $allowed, $key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
					'show_in_rest'      => array(
						'schema' => array( 'enum' => array_keys( self::ai_uses() ) ),
					),
				)
			);
		}
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_panel' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ) );
	}

	/**
	 * What an author can state about AI use.
	 *
	 * @return array
	 */
	public static function ai_uses() {
		return array(
			''          => __( 'Not stated', 'kobi-ai' ),
			'none'      => __( 'None', 'kobi-ai' ),
			'assisted'  => __( 'Assisted', 'kobi-ai' ),
			'generated' => __( 'Written by AI', 'kobi-ai' ),
		);
	}

	/**
	 * Keeps only known statements.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_ai_use( $value ) {
		return is_string( $value ) && array_key_exists( $value, self::ai_uses() ) ? $value : '';
	}

	/**
	 * Kinds of reading pill.
	 *
	 * @return array Labels by kind. The first is the default.
	 */
	public static function pills() {
		return array(
			'certified' => __( 'Certification, AI use and sources', 'kobi-ai' ),
			'facts'     => __( 'AI use, sources and date', 'kobi-ai' ),
			'ai'        => __( 'AI use only', 'kobi-ai' ),
			'sources'   => __( 'Sources only', 'kobi-ai' ),
			'date'      => __( 'Date only', 'kobi-ai' ),
		);
	}

	/**
	 * The reading pill.
	 *
	 * A post's record is certified when its author has stated the AI use and it links to at least one source. Both
	 * are shown beside the result, so readers can see the reason for it. The text itself is not judged.
	 *
	 * @param \WP_Post $post Post.
	 * @param string   $kind A key of pills().
	 * @return string Escaped HTML.
	 */
	public static function pill( $post, $kind = 'certified' ) {
		$ai_use    = self::sanitize_ai_use( get_post_meta( $post->ID, self::AI_META, true ) );
		$sources   = self::count_sources( $post->post_content );
		$updated   = (int) get_post_modified_time( 'U', true, $post ) - (int) get_post_time( 'U', true, $post ) >= DAY_IN_SECONDS;
		$certified = $ai_use && $sources;

		$facts = array(
			'record'  => array( __( 'Content record', 'kobi-ai' ), $certified ? __( 'Certified', 'kobi-ai' ) : __( 'Needs review', 'kobi-ai' ) ),
			'ai'      => array( __( 'AI use, per author', 'kobi-ai' ), self::ai_uses()[ $ai_use ] ),
			'sources' => array( __( 'Sources linked', 'kobi-ai' ), number_format_i18n( $sources ) ),
			'date'    => array( $updated ? __( 'Updated', 'kobi-ai' ) : __( 'Published', 'kobi-ai' ), $updated ? get_the_modified_date( '', $post ) : get_the_date( '', $post ) ),
		);
		$shown = array(
			'facts'   => array( 'ai', 'sources', 'date' ),
			'ai'      => array( 'ai' ),
			'sources' => array( 'sources' ),
			'date'    => array( 'date' ),
		);
		$shown = $shown[ $kind ] ?? array( 'record', 'ai', 'sources' );

		$html = '';
		foreach ( $shown as $name ) {
			$html .= sprintf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $facts[ $name ][0] ), esc_html( $facts[ $name ][1] ) );
		}
		// Kobi's own badges use yellow and the graduation cap in the same way.
		$review = in_array( 'record', $shown, true ) && ! $certified;
		return sprintf(
			'<div class="kobi-ai-pill%s" role="group" aria-label="%s"><img src="%s" alt="" width="40" height="40"><dl>%s</dl></div>',
			$review ? ' kobi-ai-pill--review' : '',
			esc_attr__( 'Kobi: about this post', 'kobi-ai' ),
			esc_url( plugins_url( $review ? 'assets/mascot.svg' : 'assets/logo.svg', PLUGIN_FILE ) ),
			$html
		);
	}

	/**
	 * Counts the different pages on other sites that a post links to, leaving out paid links.
	 *
	 * @param string $content Post content.
	 * @return int
	 */
	public static function count_sources( $content ) {
		$own   = self::host( home_url() );
		$pages = array();
		$tags  = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( 'a' ) ) {
			$url  = $tags->get_attribute( 'href' );
			$rel  = $tags->get_attribute( 'rel' );
			$host = is_string( $url ) && preg_match( '~^(https?:)?//~i', trim( $url ) ) ? self::host( trim( $url ) ) : '';
			if ( ! $host || $host === $own || ( is_string( $rel ) && preg_match( '~\bsponsored\b~i', $rel ) ) ) {
				continue;
			}
			$pages[ preg_replace( '~^(https?:)?//|/?(#.*)?$~i', '', trim( $url ) ) ] = true;
		}
		return count( $pages );
	}

	/**
	 * Host of an address, without www.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function host( $url ) {
		return preg_replace( '~^www\.~', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	}

	/**
	 * Loads the panel for the block editor.
	 */
	public static function enqueue_panel() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, self::POST_TYPES, true ) ) {
			return;
		}
		wp_enqueue_script(
			'kobi-ai-post-panel',
			plugins_url( 'assets/post-panel.js', PLUGIN_FILE ),
			array( 'wp-components', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins' ),
			VERSION,
			true
		);
		wp_set_script_translations( 'kobi-ai-post-panel', 'kobi-ai' );
	}

	/**
	 * Adds the same choice to the classic editor.
	 *
	 * @param string $post_type Post type.
	 */
	public static function add_meta_box( $post_type ) {
		if ( in_array( $post_type, self::POST_TYPES, true ) ) {
			add_meta_box( 'kobi-ai-use', __( 'Kobi AI', 'kobi-ai' ), array( __CLASS__, 'render_meta_box' ), $post_type, 'side', 'default', array( '__back_compat_meta_box' => true ) );
		}
	}

	/**
	 * Classic editor field.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render_meta_box( $post ) {
		$current = self::sanitize_ai_use( get_post_meta( $post->ID, self::AI_META, true ) );
		wp_nonce_field( self::AI_META, self::NONCE );
		printf( '<label for="kobi-ai-use-field">%s</label> <select id="kobi-ai-use-field" name="%s">', esc_html__( 'AI use in this post', 'kobi-ai' ), esc_attr( self::AI_META ) );
		foreach ( self::ai_uses() as $value => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Saves the classic editor field.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_meta_box( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE ], $_POST[ self::AI_META ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::AI_META ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, self::AI_META, sanitize_key( $_POST[ self::AI_META ] ) );
	}
}
