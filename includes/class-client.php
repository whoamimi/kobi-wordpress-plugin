<?php
/**
 * Talks to the Kobi service and caches what it returns.
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Kobi service client.
 *
 * A first audit of a repository can take many seconds, so answers are kept long after they go out of date:
 * visitors get the old copy at once while WP-Cron fetches a new one.
 */
class Client {

	const DEFAULT_URL  = 'https://kobi-github-app.vercel.app';
	const REFRESH_HOOK = 'kobi_ai_refresh';
	const EPOCH_OPTION = 'kobi_ai_cache_epoch';
	const PREFIX       = 'kobi_ai_';

	/** Badges about the contribution history, as opposed to one benchmark. */
	const HISTORY_BADGES = array( 'full', 'score', 'human' );

	const BENCHMARKS = array( 'attribution', 'provenance', 'citations', 'authorisation', 'disclosure', 'reproducibility', 'tamper', 'uncertainty' );

	const STATUSES = array( 'Certified', 'Needs review', 'Draft', 'Not enough evidence' );

	/**
	 * Address of the Kobi service, without a trailing slash.
	 *
	 * @return string
	 */
	public static function service_url() {
		/**
		 * Filters the address of the Kobi service, for sites that use their own copy of it.
		 *
		 * @param string $url Service address.
		 */
		return untrailingslashit( (string) apply_filters( 'kobi_ai_service_url', self::DEFAULT_URL ) );
	}

	/**
	 * Reads owner/repo from a name, a github.com address or an SSH remote.
	 *
	 * @param mixed $input Text to read.
	 * @return string owner/repo, or an empty string when the input is none of these.
	 */
	public static function parse_repository( $input ) {
		$path  = is_scalar( $input ) ? trim( (string) $input ) : '';
		$path  = preg_replace( '~^(?:git@github\.com:|(?:https?://|ssh://git@)?(?:www\.)?github\.com/)~i', '', $path );
		$parts = preg_split( '~[/?#]~', $path );
		$owner = $parts[0];
		$repo  = preg_replace( '~\.git$~i', '', $parts[1] ?? '' );

		if ( ! preg_match( '~^[a-z\d][a-z\d-]{0,38}$~iD', $owner ) || ! preg_match( '~^(?!\.+$)[\w.-]{1,100}$~D', $repo ) ) {
			return '';
		}
		return $owner . '/' . $repo;
	}

	/**
	 * Public certificate page of a repository.
	 *
	 * @param string $repository owner/repo.
	 * @return string
	 */
	public static function certificate_url( $repository ) {
		return self::service_url() . '/c/' . $repository;
	}

	/**
	 * Gets the audit of a repository.
	 *
	 * @param string $repository owner/repo, from parse_repository().
	 * @return array|WP_Error See parse_report() for the fields.
	 */
	public static function get_report( $repository ) {
		return self::get( 'api/audit/' . strtolower( $repository ) );
	}

	/**
	 * Gets a badge image.
	 *
	 * @param string $repository owner/repo, from parse_repository().
	 * @param string $badge      One of HISTORY_BADGES or BENCHMARKS.
	 * @param string $theme      light or dark.
	 * @return array|WP_Error Fields: svg, label, width, height.
	 */
	public static function get_badge( $repository, $badge = 'full', $theme = 'light' ) {
		$path  = 'badge/' . strtolower( $repository );
		$query = array();
		if ( in_array( $badge, self::BENCHMARKS, true ) ) {
			$path .= '/' . $badge;
		} elseif ( in_array( $badge, array( 'score', 'human' ), true ) ) {
			$query['show'] = $badge;
		}
		if ( 'dark' === $theme ) {
			$query['theme'] = 'dark';
		}
		return self::get( add_query_arg( $query, $path . '.svg' ) );
	}

	/**
	 * Fetches a resource and updates its cache. Runs from WP-Cron, where nobody waits for it.
	 *
	 * @param string $path Service path.
	 */
	public static function refresh( $path ) {
		self::fetch( (string) $path, 45 );
	}

	/**
	 * Makes every cached answer unreachable, so that each is fetched again. Old entries expire on their own.
	 */
	public static function clear_cache() {
		update_option( self::EPOCH_OPTION, (int) get_option( self::EPOCH_OPTION, 0 ) + 1 );
	}

	/**
	 * Gets a resource from the cache, or from the service when there is no copy.
	 *
	 * @param string $path Service path.
	 * @return array|WP_Error
	 */
	private static function get( $path ) {
		$key    = self::cache_key( $path );
		$entry  = get_transient( $key );
		$failed = get_transient( $key . '_e' );

		if ( is_array( $entry ) && isset( $entry['at'], $entry['data'] ) ) {
			if ( time() - $entry['at'] >= Settings::cache_lifetime() && ! $failed ) {
				self::schedule_refresh( $path );
			}
			return $entry['data'];
		}
		if ( is_array( $failed ) ) {
			return new WP_Error( $failed['code'], self::error_message( $failed['code'] ) );
		}

		// An author can wait for a first audit. A visitor should not.
		$result = self::fetch( $path, current_user_can( 'edit_posts' ) ? 20 : 5 );
		if ( is_wp_error( $result ) && 'kobi_ai_unavailable' === $result->get_error_code() ) {
			self::schedule_refresh( $path );
		}
		return $result;
	}

	/**
	 * Fetches a resource from the service and caches the outcome.
	 *
	 * @param string $path    Service path.
	 * @param int    $timeout Seconds to wait.
	 * @return array|WP_Error
	 */
	private static function fetch( $path, $timeout ) {
		$response = wp_safe_remote_get(
			self::service_url() . '/' . $path,
			array(
				'timeout'             => $timeout,
				'redirection'         => 2,
				'limit_response_size' => MB_IN_BYTES,
				// The WordPress default names the site, which Kobi has no need to know.
				'user-agent'          => 'Kobi-AI-WordPress-Plugin/' . VERSION,
			)
		);

		$status = wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );
		$data   = null;
		$code   = 404 === $status ? 'kobi_ai_not_found' : 'kobi_ai_unavailable';
		if ( 200 === $status ) {
			$data = 0 === strpos( $path, 'badge/' ) ? self::parse_badge( $body ) : self::parse_report( $body );
			if ( is_string( $data ) ) {
				$code = $data;
				$data = null;
			}
		}

		$key = self::cache_key( $path );
		if ( null === $data ) {
			set_transient( $key . '_e', array( 'code' => $code ), MINUTE_IN_SECONDS );
			if ( 'kobi_ai_not_found' === $code ) {
				// The repository may have been made private, so its old results must go too.
				delete_transient( $key );
			}
			return new WP_Error( $code, self::error_message( $code ) );
		}

		$entry = array(
			'at'   => time(),
			'data' => $data,
		);
		set_transient( $key, $entry, Settings::cache_lifetime() + WEEK_IN_SECONDS );
		delete_transient( $key . '_e' );
		return $data;
	}

	/**
	 * Asks WP-Cron to refresh a resource. WordPress ignores a request that is already queued.
	 *
	 * @param string $path Service path.
	 */
	private static function schedule_refresh( $path ) {
		if ( ! wp_next_scheduled( self::REFRESH_HOOK, array( $path ) ) ) {
			wp_schedule_single_event( time(), self::REFRESH_HOOK, array( $path ) );
		}
	}

	/**
	 * Transient name for a resource.
	 *
	 * @param string $path Service path.
	 * @return string
	 */
	private static function cache_key( $path ) {
		return self::PREFIX . md5( self::service_url() . '|' . $path . '|' . get_option( self::EPOCH_OPTION, 0 ) );
	}

	/**
	 * Checks an audit and keeps only the fields this plugin shows.
	 *
	 * @param string $body Response body.
	 * @return array|null Null when the body is not an audit.
	 */
	private static function parse_report( $body ) {
		$json = json_decode( $body, true );
		if ( ! is_array( $json ) || ! in_array( $json['status'] ?? null, self::STATUSES, true ) || ! is_array( $json['counts'] ?? null ) ) {
			return null;
		}
		$repository = self::parse_repository( $json['repo']['fullName'] ?? '' );
		$issued     = strtotime( is_string( $json['issuedAt'] ?? null ) ? $json['issuedAt'] : '' );
		if ( ! $repository || ! $issued ) {
			return null;
		}

		$counts = array();
		foreach ( array( 'human', 'assisted', 'ai', 'unknown' ) as $kind ) {
			$count           = $json['counts'][ $kind ] ?? 0;
			$counts[ $kind ] = is_numeric( $count ) ? absint( $count ) : 0;
		}
		return array(
			'repository'  => $repository,
			'issued'      => $issued,
			'certificate' => is_string( $json['certificate'] ?? null ) ? sanitize_text_field( $json['certificate'] ) : '',
			'status'      => $json['status'],
			'confidence'  => in_array( $json['confidence'] ?? null, array( 'High', 'Medium', 'Low' ), true ) ? $json['confidence'] : 'Low',
			'score'       => self::number_or_null( $json['score'] ?? null, 10 ),
			'human_share' => self::number_or_null( $json['humanShare'] ?? null, 1 ),
			'counts'      => $counts,
		);
	}

	/**
	 * Checks a badge image and reads its label and size.
	 *
	 * @param string $body Response body.
	 * @return array|string|null An error code when Kobi drew an error, or null when the body is not a badge.
	 */
	private static function parse_badge( $body ) {
		if ( ! preg_match( '~^<svg [^>]*?width="(\d+)" height="(\d+)"[^>]*><title>([^<]*)</title>.*</svg>\s*$~s', $body, $match ) ) {
			return null;
		}
		$label = sanitize_text_field( html_entity_decode( $match[3], ENT_QUOTES, 'UTF-8' ) );
		// Badges never fail with an HTTP error, because README image proxies would show a broken image.
		if ( 0 === strpos( $label, 'Kobi: Repository not found.' ) ) {
			return 'kobi_ai_not_found';
		}
		if ( false !== strpos( $label, 'No certificate issued' ) ) {
			return 'kobi_ai_unavailable';
		}
		return array(
			'svg'    => $body,
			'label'  => $label,
			'width'  => (int) $match[1],
			'height' => (int) $match[2],
		);
	}

	/**
	 * Limits a number to a range that starts at 0.
	 *
	 * @param mixed $value Value to check.
	 * @param int   $max   Upper limit.
	 * @return float|null Null when the value is not a number.
	 */
	private static function number_or_null( $value, $max ) {
		return is_int( $value ) || is_float( $value ) ? (float) max( 0, min( $max, $value ) ) : null;
	}

	/**
	 * Explains an error to an author.
	 *
	 * @param string $code Error code.
	 * @return string
	 */
	private static function error_message( $code ) {
		if ( 'kobi_ai_not_found' === $code ) {
			return __( 'Kobi could not find this repository. It may be private, renamed or misspelt. Private repositories need the Kobi GitHub App and an opt-in.', 'kobi-ai' );
		}
		return __( 'Kobi has no answer for this repository yet. A first audit can take a minute, so please try again shortly.', 'kobi-ai' );
	}
}
