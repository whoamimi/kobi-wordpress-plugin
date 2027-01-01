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
		// A span can go inside a sentence or a heading, where a div would break the paragraph.
		return sprintf( 'card' === $atts['display'] ? '<div class="%s">%s</div>' : '<span class="%s">%s</span>', esc_attr( self::CSS_CLASS ), $html );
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
		if ( $html ) {
			$html = '<div class="kobi-ai-auto">' . $html . '</div>';
		}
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

		$link   = empty( $args['showLink'] ) ? '' : Client::certificate_url( $repository );
		$report = Client::get_report( $repository );
		if ( is_wp_error( $report ) ) {
			return self::notice( $report->get_error_message() );
		}
		return 'card' === ( $args['display'] ?? '' ) ? self::card( $report, $link ) : self::badge( $report, $args['badge'] ?? 'full', $args['theme'] ?? 'light', $link );
	}

	/**
	 * Badge about a repository's contribution history, or about one benchmark.
	 *
	 * @param array  $report Report from Client::get_report().
	 * @param string $kind   full, score, human or one of Client::BENCHMARKS.
	 * @param string $theme  light or dark, for good results only, as on the Kobi website.
	 * @param string $link   Certificate address, or an empty string.
	 * @return string
	 */
	private static function badge( $report, $kind, $theme, $link ) {
		if ( in_array( $kind, Client::BENCHMARKS, true ) ) {
			$benchmark = $report['benchmarks'][ $kind ] ?? array( 'state' => 'none' );
			$passed    = 'evaluated' === $benchmark['state'];
			$items     = array( array( __( 'Kobi benchmark', 'kobi-ai' ), self::benchmarks()[ $kind ], $report['repository'] ) );
			if ( $passed ) {
				foreach ( $benchmark['results'] as list( $metric, $value ) ) {
					$items[] = array( $metric, $value );
				}
				/* translators: %s: number of cases. */
				$cases   = sprintf( _n( '%s case', '%s cases', $benchmark['cases'], 'kobi-ai' ), number_format_i18n( $benchmark['cases'] ) );
				$items[] = $benchmark['self_reported']
					? array( __( 'Self-reported', 'kobi-ai' ), $cases, __( 'Computed by Kobi from cases that the repository supplies', 'kobi-ai' ) )
					: array( __( 'Measured', 'kobi-ai' ), $cases, __( 'Measured by Kobi from the commit history', 'kobi-ai' ) );
			} else {
				$items[] = array( __( 'Result', 'kobi-ai' ), 'invalid' === $benchmark['state'] ? __( 'Invalid data', 'kobi-ai' ) : __( 'Not evaluated', 'kobi-ai' ) );
			}
		} else {
			$passed = 'Certified' === $report['status'];
			/* translators: %s: score from 0 to 10. */
			$score = array( __( 'Traceability', 'kobi-ai' ), null === $report['score'] ? __( 'n/a', 'kobi-ai' ) : sprintf( __( '%s/10', 'kobi-ai' ), number_format_i18n( $report['score'], 1 ) ), __( 'Traceability of the history, from 0 to 10', 'kobi-ai' ) );
			$human = array( __( 'Human, declared', 'kobi-ai' ), null === $report['human_share'] ? __( 'n/a', 'kobi-ai' ) : self::shares( $report )[0], __( 'Human share of commits, by declared evidence. AI use that nobody recorded appears as human.', 'kobi-ai' ) );
			$items = array( array( __( 'Kobi record', 'kobi-ai' ), self::statuses()[ $report['status'] ], $report['repository'] ), $score, $human );
			if ( 'score' === $kind ) {
				$items = array( $score );
			} elseif ( 'human' === $kind ) {
				$items = array( $human );
			}
		}
		$html = self::pill( $items, $passed, $theme );
		return $link ? sprintf( '<a class="kobi-ai-link" href="%s">%s</a>', esc_url( $link ), $html ) : $html;
	}

	/**
	 * A small pill, in the design of the pill in Kobi's VitePress plugin, which is the model for every Kobi pill. It is
	 * text, so it stays sharp at any size and takes its size from the text around it. It is made of inline elements, so
	 * it also works in a sentence or a heading.
	 *
	 * @param array  $items  Lists of name, value and optional explanation.
	 * @param bool   $passed Whether the result is there and good enough. If not, the avatar wears its cap.
	 * @param string $theme  light or dark.
	 * @return string Escaped HTML.
	 */
	public static function pill( $items, $passed = true, $theme = 'light' ) {
		$theme = 'dark' === $theme ? 'dark' : 'light';
		$parts = array();
		foreach ( $items as $item ) {
			$parts[] = sprintf(
				'<span class="kobi-ai-pill__item"%s><span>%s</span> <b>%s</b></span>',
				empty( $item[2] ) ? '' : sprintf( ' title="%s"', esc_attr( $item[2] ) ),
				esc_html( $item[0] ),
				esc_html( $item[1] )
			);
		}
		return sprintf(
			'<span class="kobi-ai-pill kobi-ai-pill--%s"><img src="%s" alt="%s" width="24" height="24"> <span class="kobi-ai-pill__items">%s</span></span>',
			$theme,
			esc_url( plugins_url( 'assets/pill-' . $theme . ( $passed ? '' : '-cap' ) . '.svg', PLUGIN_FILE ) ),
			esc_attr__( 'Kobi:', 'kobi-ai' ),
			implode( ' ', $parts ) // The spaces separate the facts in feeds and for screen readers.
		);
	}

	/**
	 * The human and AI shares as text. They are ranges, such as 86-92%, when some commits are unattributed.
	 *
	 * @param array $report Report from Client::get_report(), with a human share.
	 * @return string[]
	 */
	private static function shares( $report ) {
		list( $low, $high ) = array_map(
			function ( $share ) {
				return (int) round( $share * 100 );
			},
			$report['human_range'] ?? array( $report['human_share'], $report['human_share'] ) // Older cached reports have no range.
		);
		$shares             = array();
		foreach ( array( array( $low, $high ), array( 100 - $high, 100 - $low ) ) as list( $from, $to ) ) {
			/* translators: %s: percentage, or a range of percentages such as 86-92. */
			$shares[] = sprintf( __( '%s%%', 'kobi-ai' ), $from === $to ? $to : "$from-$to" );
		}
		return $shares;
	}

	/**
	 * Names of the results that Kobi gives a repository. The service sends "Certified" for a history that can be
	 * followed. It is shown as "Traceable", because nobody has approved the content.
	 *
	 * @return array
	 */
	private static function statuses() {
		return array(
			'Certified'           => __( 'Traceable', 'kobi-ai' ),
			'Needs review'        => __( 'Needs review', 'kobi-ai' ),
			'Draft'               => __( 'Draft', 'kobi-ai' ),
			'Not enough evidence' => __( 'Not enough evidence', 'kobi-ai' ),
		);
	}

	/**
	 * Names of the benchmarks.
	 *
	 * @return array
	 */
	private static function benchmarks() {
		return array(
			'attribution'     => __( 'Contribution attribution', 'kobi-ai' ),
			'provenance'      => __( 'Provenance preservation', 'kobi-ai' ),
			'citations'       => __( 'Citation integrity', 'kobi-ai' ),
			'authorisation'   => __( 'Agent authorisation', 'kobi-ai' ),
			'disclosure'      => __( 'Disclosure accuracy', 'kobi-ai' ),
			'reproducibility' => __( 'Research reproducibility', 'kobi-ai' ),
			'tamper'          => __( 'Tamper awareness', 'kobi-ai' ),
			'uncertainty'     => __( 'Epistemic uncertainty', 'kobi-ai' ),
		);
	}

	/**
	 * Card markup.
	 *
	 * @param array  $report Report from Client::get_report().
	 * @param string $link   Certificate address, or an empty string.
	 * @return string
	 */
	private static function card( $report, $link ) {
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
				<img src="<?php echo esc_url( plugins_url( 'assets/mascot.svg', PLUGIN_FILE ) ); ?>" alt="" width="59" height="59">
				<div>
					<span class="kobi-ai-card__label"><?php esc_html_e( 'Kobi contribution certificate', 'kobi-ai' ); ?></span>
					<strong class="kobi-ai-card__repository"><?php echo esc_html( $report['repository'] ); ?></strong>
				</div>
				<span class="kobi-ai-card__status"><?php echo esc_html( self::statuses()[ $report['status'] ] ); ?></span>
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
					<span class="kobi-ai-card__label"><?php esc_html_e( 'Declared contribution by commits', 'kobi-ai' ); ?></span>
					<span>
						<?php
						if ( null === $share ) {
							esc_html_e( 'Not enough evidence for a split', 'kobi-ai' );
						} else {
							/* translators: 1: human percentage, 2: AI percentage. Either may be a range. */
							echo esc_html( vsprintf( __( 'Human %1$s · AI %2$s', 'kobi-ai' ), self::shares( $report ) ) );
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
		return current_user_can( 'edit_posts' ) ? sprintf( '<span class="kobi-ai-notice">%s</span>', esc_html( $message ) ) : '';
	}
}
