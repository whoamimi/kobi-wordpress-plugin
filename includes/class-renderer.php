<?php
/**
 * The block and shortcode.
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

defined( 'ABSPATH' ) || exit;

/**
 * Turns Kobi results into markup.
 */
class Renderer {

	const SHORTCODE = 'kobi_certificate';
	const CSS_CLASS = 'wp-block-kobi-ai-certificate';
	const STYLE     = 'kobi-ai-certificate-style';

	/**
	 * Registers the block and the shortcode.
	 */
	public static function register() {
		register_block_type(
			dirname( PLUGIN_FILE ) . '/blocks/certificate',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
		wp_add_inline_script(
			'kobi-ai-certificate-editor-script',
			'window.kobiAi = ' . wp_json_encode( array( 'defaultRepository' => Settings::get( 'repository' ) ) ) . ';',
			'before'
		);
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Renders the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$html = self::render( $attributes );
		return $html ? sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html ) : '';
	}

	/**
	 * Renders [kobi_certificate repository="owner/repo" display="badge|card|post" pill="certified|facts|ai|sources|date" badge="full" theme="light|dark" link="yes|no"].
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'repository' => '',
				'display'    => 'badge',
				'pill'       => 'certified',
				'badge'      => 'full',
				'theme'      => 'light',
				'link'       => 'no',
			),
			$atts,
			self::SHORTCODE
		);

		$atts['showLink'] = in_array( strtolower( $atts['link'] ), array( 'yes', 'true', '1' ), true );

		$html = self::render( $atts );
		if ( ! $html ) {
			return '';
		}
		wp_enqueue_style( self::STYLE );
		return sprintf( '<div class="%s">%s</div>', esc_attr( self::CSS_CLASS ), $html );
	}

	/**
	 * Adds Kobi to a blog post, when the site owner has turned that on.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function add_to_post( $content ) {
		$position = Settings::get( 'auto_position' );
		$display  = Settings::get( 'auto_display' );
		if ( 'off' === $position || ( 'post' !== $display && ! Settings::get( 'repository' ) ) || ! is_singular( 'post' ) || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		// Excerpts are made from the content too, and should not start with Kobi's text.
		if ( doing_filter( 'get_the_excerpt' ) || post_password_required() ) {
			return $content;
		}
		// Leave a post alone when its author has already placed the same thing in it. A certificate describes a
		// repository and the pill describes the post, so one does not replace the other.
		$post = get_post();
		if ( 'post' === $display ) {
			if ( preg_match( '~kobi(-ai/|_)certificate\b[^>\]]*\bdisplay\W+post\b~', $post->post_content ) ) {
				return $content;
			}
		} elseif ( has_block( 'kobi-ai/certificate', $post ) || has_shortcode( $post->post_content, self::SHORTCODE ) ) {
			return $content;
		}

		$html = self::render_shortcode(
			array(
				'display' => $display,
				'pill'    => Settings::get( 'auto_pill' ),
			)
		);
		return 'before' === $position ? $html . $content : $content . $html;
	}

	/**
	 * Renders a badge, a card or the reading pill.
	 *
	 * @param array $args Fields: repository, display, pill, badge, theme, showLink. All optional.
	 * @return string Escaped HTML. Empty for visitors when there is nothing to show.
	 */
	public static function render( $args ) {
		if ( 'post' === ( $args['display'] ?? '' ) ) {
			$post = get_post();
			return $post ? Post_Facts::pill( $post, $args['pill'] ?? 'certified' ) : self::notice( __( 'The reading pill only works inside a post or page.', 'kobi-ai' ) );
		}

		$input      = trim( (string) ( $args['repository'] ?? '' ) );
		$repository = Client::parse_repository( '' === $input ? Settings::get( 'repository' ) : $input );
		if ( ! $repository ) {
			return self::notice( __( 'Enter a GitHub repository, such as owner/repo.', 'kobi-ai' ) );
		}

		$link = empty( $args['showLink'] ) ? '' : Client::certificate_url( $repository );
		if ( 'card' === ( $args['display'] ?? '' ) ) {
			$report = Client::get_report( $repository );
			return is_wp_error( $report ) ? self::notice( $report->get_error_message() ) : self::card( $report, $link );
		}
		$badge = Client::get_badge( $repository, $args['badge'] ?? 'full', $args['theme'] ?? 'light' );
		return is_wp_error( $badge ) ? self::notice( $badge->get_error_message() ) : self::badge( $badge, $link );
	}

	/**
	 * Badge markup. The image is embedded, so visitors' browsers never contact Kobi, and scripts in an SVG
	 * do not run inside an img element.
	 *
	 * @param array  $badge Badge from Client::get_badge().
	 * @param string $link  Certificate address, or an empty string.
	 * @return string
	 */
	private static function badge( $badge, $link ) {
		if ( is_feed() ) { // Feed readers drop embedded images.
			$html = esc_html( $badge['label'] );
		} else {
			$html = sprintf(
				'<img class="kobi-ai-badge" src="%s" alt="%s" width="%d" height="%d" decoding="async">',
				esc_attr( 'data:image/svg+xml,' . rawurlencode( $badge['svg'] ) ),
				esc_attr( $badge['label'] ),
				$badge['width'],
				$badge['height']
			);
		}
		return $link ? sprintf( '<a href="%s">%s</a>', esc_url( $link ), $html ) : $html;
	}

	/**
	 * Card markup.
	 *
	 * @param array  $report Report from Client::get_report().
	 * @param string $link   Certificate address, or an empty string.
	 * @return string
	 */
	private static function card( $report, $link ) {
		$statuses    = array(
			'Certified'           => __( 'Certified', 'kobi-ai' ),
			'Needs review'        => __( 'Needs review', 'kobi-ai' ),
			'Draft'               => __( 'Draft', 'kobi-ai' ),
			'Not enough evidence' => __( 'Not enough evidence', 'kobi-ai' ),
		);
		$confidences = array(
			'High'   => __( 'High confidence', 'kobi-ai' ),
			'Medium' => __( 'Medium confidence', 'kobi-ai' ),
			'Low'    => __( 'Low confidence', 'kobi-ai' ),
		);
		$kinds       = array(
			'human'    => __( 'Human', 'kobi-ai' ),
			'assisted' => __( 'AI-assisted', 'kobi-ai' ),
			'ai'       => __( 'AI agent', 'kobi-ai' ),
			'unknown'  => __( 'Unattributed', 'kobi-ai' ),
		);
		$share       = $report['human_share'];
		$human       = null === $share ? 0 : (int) round( $share * 100 );

		ob_start();
		?>
		<div class="kobi-ai-card">
			<div class="kobi-ai-card__head">
				<img src="<?php echo esc_url( plugins_url( 'assets/mascot.svg', PLUGIN_FILE ) ); ?>" alt="" width="64" height="59">
				<div>
					<span class="kobi-ai-card__label"><?php esc_html_e( 'Kobi contribution certificate', 'kobi-ai' ); ?></span>
					<strong class="kobi-ai-card__repository"><?php echo esc_html( $report['repository'] ); ?></strong>
				</div>
				<span class="kobi-ai-card__status"><?php echo esc_html( $statuses[ $report['status'] ] ); ?></span>
			</div>
			<div class="kobi-ai-card__figures">
				<div>
					<span class="kobi-ai-card__label"><?php esc_html_e( 'Traceability', 'kobi-ai' ); ?></span>
					<span class="kobi-ai-card__score">
						<?php
						if ( null === $report['score'] ) {
							esc_html_e( 'No score', 'kobi-ai' );
						} else {
							/* translators: %s: score from 0 to 10. */
							echo esc_html( sprintf( __( '%s of 10', 'kobi-ai' ), number_format_i18n( $report['score'], 1 ) ) );
						}
						?>
					</span>
					<span><?php echo esc_html( $confidences[ $report['confidence'] ] ); ?></span>
				</div>
				<div class="kobi-ai-card__split">
					<span class="kobi-ai-card__label"><?php esc_html_e( 'Contribution by commits', 'kobi-ai' ); ?></span>
					<span>
						<?php
						if ( null === $share ) {
							esc_html_e( 'Not enough evidence for a split', 'kobi-ai' );
						} else {
							/* translators: 1: human percentage, 2: AI percentage. */
							echo esc_html( sprintf( __( 'Human %1$d%% · AI %2$d%%', 'kobi-ai' ), $human, 100 - $human ) );
						}
						?>
					</span>
					<?php if ( null !== $share ) : ?>
						<span class="kobi-ai-card__meter" aria-hidden="true"><span style="width:<?php echo (int) $human; ?>%"></span></span>
					<?php endif; ?>
				</div>
			</div>
			<dl class="kobi-ai-card__counts">
				<?php foreach ( $kinds as $kind => $label ) : ?>
					<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( number_format_i18n( $report['counts'][ $kind ] ) ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<p class="kobi-ai-card__note"><?php esc_html_e( 'Commits by author type. The score rates how traceable the history is, not how human it is. AI use that nobody recorded appears as human.', 'kobi-ai' ); ?></p>
			<p class="kobi-ai-card__foot">
				<span>
					<?php
					/* translators: 1: certificate number, 2: date. */
					echo esc_html( sprintf( __( '%1$s, issued %2$s', 'kobi-ai' ), $report['certificate'], wp_date( get_option( 'date_format' ), $report['issued'] ) ) );
					?>
				</span>
				<?php if ( $link ) : ?>
					<a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'View full certificate', 'kobi-ai' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
		// Without the indentation, wpautop has no line breaks to turn into <br> or <p>.
		return preg_replace( '/\s*[\r\n]\s*|\t+/', '', ob_get_clean() );
	}

	/**
	 * A message that only people who can fix the problem see.
	 *
	 * @param string $message Plain text.
	 * @return string
	 */
	private static function notice( $message ) {
		return current_user_can( 'edit_posts' ) ? sprintf( '<p class="kobi-ai-notice">%s</p>', esc_html( $message ) ) : '';
	}
}
