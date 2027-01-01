<?php
/**
 * Plugin tests. Every request to Kobi is answered by respond().
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers the client, the output and the settings.
 */
class Plugin_Test extends WP_UnitTestCase {

	/**
	 * Requests made, as URL => arguments.
	 *
	 * @var array
	 */
	private $requests = array();

	/**
	 * Next answer: status and body, or null for a timeout.
	 *
	 * @var array|null
	 */
	private $answer;

	/**
	 * Replaces the network.
	 */
	public function set_up() {
		parent::set_up();
		Post_Facts::register(); // Older test libraries unregister meta after each test.
		$this->answer = array( 200, wp_json_encode( self::audit() ) );
		add_filter( 'pre_http_request', array( $this, 'respond' ), 10, 3 );
	}

	/**
	 * Answers a request.
	 *
	 * @param mixed  $response Ignored.
	 * @param array  $args     Request arguments.
	 * @param string $url      Address.
	 * @return array|\WP_Error
	 */
	public function respond( $response, $args, $url ) {
		$this->requests[ $url ] = $args;
		$answer                 = $this->answer;
		return $answer ? array(
			'headers'  => array(),
			'body'     => $answer[1],
			'response' => array(
				'code'    => $answer[0],
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		) : new \WP_Error( 'http_request_failed', 'Timed out' );
	}

	/**
	 * A Kobi audit.
	 *
	 * @param array $changes Fields to replace.
	 * @return array
	 */
	private static function audit( $changes = array() ) {
		return array_merge(
			array(
				'repo'        => array( 'fullName' => 'Octo/Repo' ),
				'issuedAt'    => '2026-12-31T09:33:30.775Z',
				'certificate' => 'KOBI-2026-1231-AB50',
				'status'      => 'Certified',
				'confidence'  => 'High',
				'score'       => 8.7,
				'humanShare'  => 0.857,
				'counts'      => array(
					'human'    => 1200,
					'assisted' => 6,
					'ai'       => 3,
					'unknown'  => 0,
				),
				'benchmarks'  => array(
					self::benchmark( 'citations', array( 'Precision' => '80%', 'Recall' => '66.7%' ) ), // phpcs:ignore WordPress.Arrays
					self::benchmark( 'authorisation', array( 'Violation rate' => '2.5%' ), 'commit history' ),
					array(
						'id'      => 'tamper',
						'state'   => 'invalid',
						'results' => array(),
					),
					array(
						'id'      => 'disclosure',
						'state'   => 'not evaluated',
						'results' => array(),
					),
					array( 'id' => 'other' ),
					'nonsense',
				),
			),
			$changes
		);
	}

	/**
	 * An evaluated benchmark of a Kobi audit.
	 *
	 * @param string $id      Benchmark.
	 * @param array  $results Values by metric.
	 * @param string $source  Where the cases come from.
	 * @return array
	 */
	private static function benchmark( $id, $results, $source = 'repository cases' ) {
		$list = array();
		foreach ( $results as $metric => $display ) {
			$list[] = compact( 'metric', 'display' );
		}
		return array(
			'id'      => $id,
			'state'   => 'evaluated',
			'source'  => $source,
			'cases'   => 40,
			'results' => $list,
		);
	}

	/**
	 * Signs in as a role.
	 *
	 * @param string $role Role.
	 */
	private function sign_in( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * Makes every cached result out of date.
	 */
	private function age_cache() {
		add_filter(
			'option_' . Settings::OPTION,
			static function () {
				return array( 'lifetime' => 0 );
			}
		);
		add_filter(
			'default_option_' . Settings::OPTION,
			static function () {
				return array( 'lifetime' => 0 );
			}
		);
	}

	/**
	 * Accepts the forms that Kobi accepts, and nothing else.
	 *
	 * @dataProvider repositories
	 * @param mixed  $input    Input.
	 * @param string $expected Result.
	 */
	public function test_parse_repository( $input, $expected ) {
		$this->assertSame( $expected, Client::parse_repository( $input ) );
	}

	/**
	 * Inputs and results.
	 *
	 * @return array
	 */
	public static function repositories() {
		return array(
			array( ' octo/repo ', 'octo/repo' ),
			array( 'https://github.com/octo/repo.js/tree/main?x=1#y', 'octo/repo.js' ),
			array( 'www.github.com/octo/repo.git', 'octo/repo' ),
			array( 'git@github.com:octo/repo.git', 'octo/repo' ),
			array( 'ssh://git@github.com/octo/repo', 'octo/repo' ),
			array( 'https://example.com/octo/repo', '' ),
			array( 'octo/..', '' ),
			array( 'octo', '' ),
			array( "octo/repo\nx", '' ),
			array( 'octo/<script>', '' ),
			array( array( 'octo/repo' ), '' ),
			array( null, '' ),
		);
	}

	/**
	 * Text that a reader sees in the output of a shortcode.
	 *
	 * @param string $options Shortcode attributes.
	 * @return string
	 */
	private static function badge_text( $options ) {
		return trim( wp_strip_all_tags( do_shortcode( "[kobi_certificate repository='o/r' $options]" ) ) );
	}

	/**
	 * The badge is small inline text, unlinked unless asked, and fetched once.
	 */
	public function test_badge_shortcode() {
		$html = do_shortcode( '[kobi_certificate repository="octo/repo"]' );
		$this->assertStringStartsWith( '<span class="wp-block-kobi-ai-certificate"><span class="kobi-ai-pill kobi-ai-pill--light"><img ', $html );
		$this->assertSame( 'Kobi record Traceable Traceability 8.7/10 Human, declared 86%', trim( wp_strip_all_tags( $html ) ) );
		$this->assertDoesNotMatchRegularExpression( '~<(div|p|dl)\b~', $html ); // These would end the paragraph around it.
		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringNotContainsString( 'vercel.app', $html );
		$this->assertTrue( wp_style_is( Renderer::STYLE ) );

		$html = do_shortcode( '[kobi_certificate repository="Octo/Repo" link="yes" badge="tamper"]' );
		$this->assertStringContainsString( '<a class="kobi-ai-link" href="https://kobi-github-app.vercel.app/c/Octo/Repo">', $html );
		$this->assertSame( array( 'https://kobi-github-app.vercel.app/api/audit/octo/repo' ), array_keys( $this->requests ) );
		$this->assertStringNotContainsString( 'example.org', reset( $this->requests )['user-agent'] );
	}

	/**
	 * Each kind of badge shows its own results, and an unknown one falls back to the default.
	 */
	public function test_badge_kinds() {
		$expected = array(
			'full'          => 'Kobi record Traceable Traceability 8.7/10 Human, declared 86%',
			'score'         => 'Traceability 8.7/10',
			'human'         => 'Human, declared 86%',
			'citations'     => 'Kobi benchmark Citation integrity Precision 80% Recall 66.7% Self-reported 40 cases',
			'authorisation' => 'Kobi benchmark Agent authorisation Violation rate 2.5% Measured 40 cases',
			'tamper'        => 'Kobi benchmark Tamper awareness Result Invalid data',
			'disclosure'    => 'Kobi benchmark Disclosure accuracy Result Not evaluated',
			'uncertainty'   => 'Kobi benchmark Epistemic uncertainty Result Not evaluated',
			'../../evil'    => 'Kobi record Traceable Traceability 8.7/10 Human, declared 86%',
		);
		foreach ( $expected as $kind => $text ) {
			$this->assertSame( $text, self::badge_text( "badge='$kind'" ) );
		}
		foreach ( Client::BENCHMARKS as $kind ) {
			$this->assertNotSame( $expected['full'], self::badge_text( "badge='$kind'" ), $kind );
		}
		foreach ( array( 'light', 'light-cap', 'dark', 'dark-cap' ) as $avatar ) {
			$this->assertFileExists( dirname( __DIR__ ) . "/assets/pill-$avatar.svg" );
		}
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * Every badge has the chosen theme, and the avatar wears its cap when the result is missing or not good enough.
	 */
	public function test_badge_themes() {
		$look = static function ( $options ) {
			preg_match( '~kobi-ai-pill--(\w+)"><img src="[^"]*/pill-([\w-]+)\.svg~', do_shortcode( "[kobi_certificate repository='o/r' $options]" ), $match );
			return array_slice( $match, 1 );
		};
		$this->assertSame( array( 'light', 'light' ), $look( 'theme="x"' ) );
		$this->assertSame( array( 'dark', 'dark' ), $look( 'theme="dark"' ) );
		$this->assertSame( array( 'dark', 'dark' ), $look( 'theme="dark" badge="citations"' ) );
		$this->assertSame( array( 'dark', 'dark-cap' ), $look( 'theme="dark" badge="disclosure"' ) );
		foreach ( array( 'Needs review', 'Draft', 'Not enough evidence' ) as $status ) {
			$this->answer[1] = wp_json_encode( self::audit( array( 'status' => $status ) ) );
			Client::clear_cache();
			$this->assertSame( array( 'light', 'light-cap' ), $look( '' ) );
			$this->assertSame( array( 'dark', 'dark-cap' ), $look( 'theme="dark"' ) );
		}
	}

	/**
	 * The card shows the audit as text.
	 */
	public function test_card() {
		$html = render_block(
			array(
				'blockName' => 'kobi-ai/certificate',
				'attrs'     => array(
					'repository' => 'octo/repo',
					'display'    => 'card',
					'align'      => 'center',
				),
			)
		);
		foreach ( array( 'aligncenter', 'Octo/Repo', '8.7 of 10', 'High confidence', 'Human 86% · AI 14%', '<dt>Human</dt><dd>1,200</dd>', 'KOBI-2026-1231-AB50, issued December 31, 2026' ) as $part ) {
			$this->assertStringContainsString( $part, $html );
		}
		$this->assertStringNotContainsString( '<a ', $html );
		$this->assertStringNotContainsString( '<br', wpautop( $html ) );
	}

	/**
	 * Commits that nobody can be named for make the share a range, and a broken range is ignored.
	 */
	public function test_share_as_a_range() {
		$ranges = array(
			array( array( 'low' => 0.8, 'high' => 0.925 ), 'Human, declared 80-93%', 'Human 80-93% · AI 7-20%' ), // phpcs:ignore WordPress.Arrays
			array( array( 'low' => 0.857, 'high' => 0.857 ), 'Human, declared 86%', 'Human 86% · AI 14%' ), // phpcs:ignore WordPress.Arrays
			array( array( 'low' => '<b>' ), 'Human, declared 86%', 'Human 86% · AI 14%' ),
			array( 'x', 'Human, declared 86%', 'Human 86% · AI 14%' ),
		);
		foreach ( $ranges as $i => list( $range, $badge, $card ) ) {
			$this->answer[1] = wp_json_encode( self::audit( array( 'humanShareRange' => $range ) ) );
			$repository      = "repository='o/r$i'";
			$this->assertSame( $badge, trim( wp_strip_all_tags( do_shortcode( "[kobi_certificate $repository badge='human']" ) ) ) );
			$this->assertStringContainsString( $card, do_shortcode( "[kobi_certificate $repository display='card']" ) );
		}
	}

	/**
	 * Missing figures are named, and hostile text is not trusted.
	 */
	public function test_card_with_odd_audit() {
		$this->answer[1] = wp_json_encode(
			self::audit(
				array(
					'status'      => 'Not enough evidence',
					'score'       => null,
					'humanShare'  => null,
					'certificate' => '<script>alert(1)</script>"',
					'confidence'  => array(),
					'counts'      => array( 'human' => 'x' ),
					'benchmarks'  => array( self::benchmark( 'citations', array( '<script>x</script>"Precision' => '<img src=x>80%' ) ) ),
				)
			)
		);

		$html = do_shortcode( '[kobi_certificate repository="octo/repo" display="card"]' );
		$this->assertStringContainsString( 'No score', $html );
		$this->assertStringContainsString( 'Not enough evidence for a split', $html );
		$this->assertStringNotContainsString( '<script', $html );

		$this->assertSame( 'Kobi record Not enough evidence Traceability n/a Human, declared n/a', self::badge_text( '' ) );
		$html = do_shortcode( '[kobi_certificate repository="octo/repo" badge="citations"]' );
		$this->assertStringContainsString( '&quot;Precision</span> <b>80%</b>', $html );
		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * Only authors see why nothing is shown.
	 *
	 * @dataProvider failures
	 * @param array|null $answer  Answer from Kobi.
	 * @param string     $message Part of the message.
	 */
	public function test_failures( $answer, $message ) {
		$this->answer = $answer;
		foreach ( array( 'card', 'badge' ) as $display ) {
			wp_set_current_user( 0 );
			$this->assertSame( '', do_shortcode( "[kobi_certificate repository='o/r' display='$display']" ) );
			$this->sign_in( 'contributor' );
			$this->assertStringContainsString( $message, do_shortcode( "[kobi_certificate repository='o/r' display='$display']" ) );
		}
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * Failures.
	 *
	 * @return array
	 */
	public static function failures() {
		return array(
			'missing repository' => array( array( 404, '{"error":"Repository not found"}' ), 'could not find' ),
			'rate limit'         => array( array( 503, '{}' ), 'no answer' ),
			'timeout'            => array( null, 'no answer' ),
			'not Kobi'           => array( array( 200, '<html>' ), 'no answer' ),
		);
	}

	/**
	 * Visitors get the old copy while WP-Cron fetches a new one.
	 */
	public function test_stale_results_refresh_in_background() {
		$path = 'api/audit/o/r';
		$show = function () {
			return do_shortcode( '[kobi_certificate repository="o/r"]' );
		};
		$show();
		$this->assertFalse( wp_next_scheduled( Client::REFRESH_HOOK, array( $path ) ) );

		$this->age_cache();
		$this->requests  = array();
		$this->answer[1] = wp_json_encode( self::audit( array( 'status' => 'Draft' ) ) );
		$this->assertStringContainsString( 'Traceable', $show() );
		$this->assertSame( array(), $this->requests );
		$this->assertIsInt( wp_next_scheduled( Client::REFRESH_HOOK, array( $path ) ) );

		do_action( Client::REFRESH_HOOK, $path );
		$this->assertStringContainsString( 'Draft', $show() );

		// An outage keeps the last result.
		$this->answer = null;
		do_action( Client::REFRESH_HOOK, $path );
		$this->assertStringContainsString( 'Draft', $show() );

		// A repository that is gone, or now private, does not.
		$this->answer = array( 404, '{}' );
		do_action( Client::REFRESH_HOOK, $path );
		$this->assertSame( '', $show() );
	}

	/**
	 * Clearing the cache fetches results again.
	 */
	public function test_clear_cache() {
		Client::get_report( 'o/r' );
		$this->requests = array();
		Client::get_report( 'o/r' );
		$this->assertCount( 0, $this->requests );
		Client::clear_cache();
		Client::get_report( 'o/r' );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * The editor preview is limited to people who can edit.
	 */
	public function test_editor_preview() {
		$request = new WP_REST_Request( 'GET', '/wp/v2/block-renderer/kobi-ai/certificate' );
		$request->set_param( 'context', 'edit' );
		$request->set_param( 'attributes', array( 'repository' => 'o/r' ) );
		$this->assertSame( 401, rest_do_request( $request )->get_status() );
		$this->sign_in( 'author' );
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'kobi-ai-pill', $response->get_data()['rendered'] );
	}

	/**
	 * Settings are cleaned, and the default repository is used.
	 */
	public function test_settings() {
		$input = array(
			'repository' => 'https://github.com/octo/default',
			'lifetime'   => '5',
			'other'      => 'x',
		);
		$clean = Settings::sanitize( $input );
		$this->assertSame(
			array(
				'repository'    => 'octo/default',
				'auto_position' => 'off',
				'auto_display'  => 'post',
				'auto_pill'     => 'certified',
				'lifetime'      => HOUR_IN_SECONDS,
			),
			$clean
		);
		update_option( Settings::OPTION, $clean );

		require_once ABSPATH . 'wp-admin/includes/template.php';
		$this->assertSame( 'octo/default', Settings::sanitize( array( 'repository' => 'nonsense' ) )['repository'] );
		$this->assertNotEmpty( get_settings_errors( Settings::OPTION ) );

		do_shortcode( '[kobi_certificate]' );
		$this->assertArrayHasKey( 'https://kobi-github-app.vercel.app/api/audit/octo/default', $this->requests );
	}

	/**
	 * Shows a post as a visitor would see it.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $content  Post content.
	 * @param string $type     Post type.
	 * @return string
	 */
	private function view_post( $settings, $content = 'Hello.', $type = 'post' ) {
		update_option( Settings::OPTION, $settings );
		$id = self::factory()->post->create(
			array(
				'post_content' => $content,
				'post_excerpt' => '',
				'post_type'    => $type,
			)
		);
		$this->go_to( get_permalink( $id ) );
		the_post();
		return apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	}

	/**
	 * Automatic display is off until chosen, and appears once, on single blog posts only.
	 */
	public function test_automatic_display() {
		$on = array(
			'repository'    => 'octo/repo',
			'auto_position' => 'after',
			'auto_display'  => 'badge',
		);
		$this->assertStringNotContainsString( 'kobi-ai', $this->view_post( array( 'repository' => 'octo/repo' ) ) );
		$this->assertStringNotContainsString( 'kobi-ai', $this->view_post( array_merge( $on, array( 'repository' => '' ) ) ) );
		$this->assertStringNotContainsString( 'kobi-ai', $this->view_post( $on, 'Hello.', 'page' ) );
		$this->assertCount( 0, $this->requests );

		$html = $this->view_post( $on );
		$this->assertStringStartsWith( '<p>Hello.</p>', $html );
		$this->assertSame( 1, substr_count( $html, 'class="kobi-ai-pill ' ) );
		$this->assertStringNotContainsString( '<a ', $html );

		$html = $this->view_post(
			array(
				'repository'    => 'octo/repo',
				'auto_position' => 'before',
				'auto_display'  => 'card',
			)
		);
		$this->assertStringStartsWith( '<div class="kobi-ai-auto"><div class="wp-block-kobi-ai-certificate"><div class="kobi-ai-card">', $html );
		$this->assertStringNotContainsString( 'Kobi', get_the_excerpt() );

		$this->assertSame( 1, substr_count( $this->view_post( $on, '[kobi_certificate]' ), 'class="kobi-ai-pill ' ) );
		$this->assertSame( 1, substr_count( $this->view_post( $on, '<!-- wp:kobi-ai/certificate /-->' ), 'class="kobi-ai-pill ' ) );

		$this->view_post( $on );
		$this->go_to( home_url( '/' ) );
		the_post();
		$this->assertStringNotContainsString( 'kobi-ai', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	}

	/**
	 * The reading pill describes the post, needs no repository and contacts nobody.
	 */
	public function test_reading_pill() {
		$on   = array(
			'auto_position' => 'before',
			'auto_pill'     => 'facts',
		);
		$html = $this->view_post( $on, '<a href="https://a.example/x">1</a>' );
		$this->assertStringStartsWith( '<div class="kobi-ai-auto"><span class="wp-block-kobi-ai-certificate"><span class="kobi-ai-pill ', $html );
		$this->assertStringContainsString( 'AI use, per author</span> <b>Not stated</b>', $html );
		$this->assertStringContainsString( 'Sources linked</span> <b>1</b>', $html );
		$this->assertStringContainsString( 'Published</span> <b>', $html );

		update_post_meta( get_the_ID(), Post_Facts::AI_META, 'assisted' );
		$this->assertStringContainsString( '<b>Assisted</b>', do_shortcode( '[kobi_certificate display="post"]' ) );
		update_post_meta( get_the_ID(), Post_Facts::AI_META, '<b>bad' );
		$this->assertStringContainsString( '<b>Not stated</b>', do_shortcode( '[kobi_certificate display="post"]' ) );

		foreach ( array( '[kobi_certificate display="post"]', '<!-- wp:kobi-ai/certificate {"display":"post"} /-->' ) as $own ) {
			$this->assertSame( 1, substr_count( $this->view_post( $on, $own ), 'kobi-ai-pill__item" title="As stated' ) );
		}
		$this->assertCount( 0, $this->requests );

		$html = $this->view_post( $on, '[kobi_certificate repository="o/r"]' );
		$this->assertStringContainsString( 'AI use, per author</span> <b>', $html );
		$this->assertStringContainsString( 'Traceability</span> <b>8.7/10</b>', $html );
	}

	/**
	 * The default pill certifies a post only when both parts of its record are there.
	 */
	public function test_certification() {
		$source = '<a href="https://a.example/">source</a>';
		$cases  = array(
			array( '', 'No links.', 'Needs review' ),
			array( '', $source, 'Needs review' ),
			array( 'generated', 'No links.', 'Needs review' ),
			array( 'generated', $source, 'Certified' ),
			array( 'none', $source, 'Certified' ),
		);
		foreach ( $cases as list( $ai_use, $content, $status ) ) {
			$this->view_post( array(), $content );
			update_post_meta( get_the_ID(), Post_Facts::AI_META, $ai_use );
			$html = do_shortcode( '[kobi_certificate display="post"]' );
			$this->assertStringContainsString( "Record</span> <b>$status</b>", $html );
			$this->assertSame( 'Certified' !== $status, strpos( $html, 'pill-light-cap.svg' ) !== false );
		}
	}

	/**
	 * Each kind of pill shows its own facts, and an unknown one falls back to the default.
	 */
	public function test_pill_kinds() {
		$expected = array(
			'certified' => 3,
			'facts'     => 3,
			'ai'        => 1,
			'sources'   => 1,
			'date'      => 1,
			'unknown'   => 3,
		);
		$this->view_post( array() );
		foreach ( $expected as $kind => $count ) {
			$html = do_shortcode( "[kobi_certificate display='post' pill='$kind']" );
			$this->assertSame( $count, substr_count( $html, '"kobi-ai-pill__item"' ), $kind );
			$this->assertSame( in_array( $kind, array( 'certified', 'unknown' ), true ), strpos( $html, 'Record</span> <b>' ) !== false, $kind );
		}
		$block = wp_json_file_decode( dirname( __DIR__ ) . '/blocks/certificate/block.json', array( 'associative' => true ) );
		$this->assertSame( array_keys( Post_Facts::pills() ), $block['attributes']['pill']['enum'] );
	}

	/**
	 * A changed post shows when it changed.
	 */
	public function test_updated_date() {
		global $wpdb;
		$id = self::factory()->post->create( array( 'post_date' => '2026-01-01 10:00:00' ) );
		$wpdb->update( $wpdb->posts, array( 'post_modified_gmt' => '2026-03-01 10:00:00', 'post_modified' => '2026-03-01 10:00:00' ), array( 'ID' => $id ) ); // phpcs:ignore
		clean_post_cache( $id );
		$this->assertStringContainsString( 'Updated</span> <b>March 1, 2026</b>', Post_Facts::pill( get_post( $id ), 'date' ) );
	}

	/**
	 * Counts each outside page once, and leaves out this site, paid links and other schemes.
	 */
	public function test_count_sources() {
		$links = array( 'https://a.example/x', 'http://a.example/x/#part', 'https://a.example/y?z=1', '//b.example', 'http://www.example.org/own', '/own', '#top', 'mailto:a@b.example', 'javascript:alert(1)' );
		$html  = '<a>no address</a><a rel="nofollow sponsored" href="https://ad.example/">ad</a>';
		foreach ( $links as $link ) {
			$html .= '<a href="' . $link . '">link</a>';
		}
		$this->assertSame( 3, Post_Facts::count_sources( $html ) );
	}

	/**
	 * Only people who can edit a post can state its AI use.
	 */
	public function test_ai_use_permissions() {
		$this->sign_in( 'author' );
		$own   = self::factory()->post->create( array( 'post_author' => get_current_user_id() ) );
		$other = self::factory()->post->create( array( 'post_author' => 1 ) );
		$save  = function ( $id, $value ) {
			$request = new WP_REST_Request( 'POST', "/wp/v2/posts/$id" );
			$request->set_param( 'meta', array( Post_Facts::AI_META => $value ) );
			return rest_do_request( $request )->get_status();
		};
		$this->assertSame( 200, $save( $own, 'none' ) );
		$this->assertSame( 'none', get_post_meta( $own, Post_Facts::AI_META, true ) );
		$this->assertSame( 400, $save( $own, 'other' ) );
		$this->assertSame( 403, $save( $other, 'none' ) );

		$_POST = array(
			Post_Facts::AI_META => 'assisted',
			Post_Facts::NONCE   => 'wrong',
		);
		Post_Facts::save_meta_box( $own );
		$this->assertSame( 'none', get_post_meta( $own, Post_Facts::AI_META, true ) );
		$_POST[ Post_Facts::NONCE ] = wp_create_nonce( Post_Facts::AI_META );
		Post_Facts::save_meta_box( $own );
		Post_Facts::save_meta_box( $other );
		$this->assertSame( 'assisted', get_post_meta( $own, Post_Facts::AI_META, true ) );
		$this->assertSame( '', get_post_meta( $other, Post_Facts::AI_META, true ) );
	}

	/**
	 * Deleting the plugin leaves nothing behind.
	 */
	public function test_uninstall() {
		global $wpdb;
		update_option( Settings::OPTION, Settings::DEFAULTS );
		Client::clear_cache();
		Client::get_report( 'o/r' );
		$post = self::factory()->post->create();
		update_post_meta( $post, Post_Facts::AI_META, 'none' );
		wp_schedule_single_event( time(), Client::REFRESH_HOOK, array( 'x' ) );

		define( 'WP_UNINSTALL_PLUGIN', 'kobi-ai/kobi-ai.php' );
		require dirname( __DIR__ ) . '/uninstall.php';

		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE '%kobi%'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$this->assertFalse( metadata_exists( 'post', $post, Post_Facts::AI_META ) );
		$this->assertFalse( wp_next_scheduled( Client::REFRESH_HOOK, array( 'x' ) ) );
	}

	/**
	 * Every place that names the version agrees.
	 */
	public function test_versions() {
		$root   = dirname( __DIR__ );
		$header = get_file_data( "$root/kobi-ai.php", array( 'version' => 'Version' ) );
		$readme = get_file_data( "$root/readme.txt", array( 'version' => 'Stable tag' ) );
		$asset  = require "$root/blocks/certificate/index.asset.php";
		$block  = wp_json_file_decode( "$root/blocks/certificate/block.json", array( 'associative' => true ) );
		$this->assertSame( array_fill( 0, 4, VERSION ), array( $header['version'], $readme['version'], $asset['version'], $block['version'] ) );
		$this->assertContains( '= ' . VERSION . ' =', file( "$root/readme.txt", FILE_IGNORE_NEW_LINES ), 'No changelog entry.' );
	}
}
