<?php
/**
 * Settings and the Settings > Kobi AI screen.
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 */
class Settings {

	const OPTION       = 'kobi_ai_settings';
	const PAGE         = 'kobi-ai';
	const CLEAR_ACTION = 'kobi_ai_clear_cache';

	const DEFAULTS = array(
		'repository'    => '',
		'auto_position' => 'off',
		'auto_display'  => 'post',
		'auto_pill'     => 'certified',
		'lifetime'      => HOUR_IN_SECONDS,
	);

	/**
	 * Hooks used in the dashboard.
	 */
	public static function register_hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_text' ) );
		add_action( 'admin_post_' . self::CLEAR_ACTION, array( __CLASS__, 'clear_cache' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( __CLASS__, 'add_action_link' ) );
	}

	/**
	 * Reads one setting.
	 *
	 * @param string $name Setting name.
	 * @return mixed
	 */
	public static function get( $name ) {
		$settings = get_option( self::OPTION );
		return is_array( $settings ) && isset( $settings[ $name ] ) ? $settings[ $name ] : self::DEFAULTS[ $name ];
	}

	/**
	 * How long a result counts as up to date, in seconds.
	 *
	 * @return int
	 */
	public static function cache_lifetime() {
		return (int) self::get( 'lifetime' );
	}

	/**
	 * Choices for the cache lifetime. Kobi itself keeps results for 10 minutes, so less would gain nothing.
	 *
	 * @return array
	 */
	private static function lifetimes() {
		return array(
			10 * MINUTE_IN_SECONDS => __( '10 minutes', 'kobi-ai' ),
			HOUR_IN_SECONDS        => __( '1 hour', 'kobi-ai' ),
			12 * HOUR_IN_SECONDS   => __( '12 hours', 'kobi-ai' ),
			DAY_IN_SECONDS         => __( '1 day', 'kobi-ai' ),
		);
	}

	/**
	 * Choices for showing the default repository on every blog post.
	 *
	 * @return array
	 */
	private static function positions() {
		return array(
			'off'    => __( 'Off', 'kobi-ai' ),
			'before' => __( 'Above the post', 'kobi-ai' ),
			'after'  => __( 'Below the post', 'kobi-ai' ),
		);
	}

	/**
	 * Choices for what to show on every blog post.
	 *
	 * @return array
	 */
	private static function displays() {
		return array(
			'post'  => __( 'Reading pill: about each post', 'kobi-ai' ),
			'badge' => __( 'Repository badge', 'kobi-ai' ),
			'card'  => __( 'Repository certificate card', 'kobi-ai' ),
		);
	}

	/**
	 * Adds the settings screen.
	 */
	public static function add_page() {
		$hook = add_options_page( __( 'Kobi AI', 'kobi-ai' ), __( 'Kobi AI', 'kobi-ai' ), 'manage_options', self::PAGE, array( __CLASS__, 'render_page' ) );
		add_action(
			'admin_print_styles-' . $hook,
			static function () {
				wp_enqueue_style( Renderer::STYLE );
			}
		);
	}

	/**
	 * Registers the option and its fields.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::DEFAULTS,
			)
		);
		add_settings_section( 'main', '', '__return_null', self::PAGE );
		add_settings_field( 'repository', __( 'Default repository', 'kobi-ai' ), array( __CLASS__, 'render_repository_field' ), self::PAGE, 'main', array( 'label_for' => 'kobi-ai-repository' ) );
		add_settings_field( 'auto_position', __( 'Show on all blog posts', 'kobi-ai' ), array( __CLASS__, 'render_position_field' ), self::PAGE, 'main', array( 'label_for' => 'kobi-ai-auto_position' ) );
		add_settings_field( 'auto_display', __( 'Show as', 'kobi-ai' ), array( __CLASS__, 'render_display_field' ), self::PAGE, 'main', array( 'label_for' => 'kobi-ai-auto_display' ) );
		add_settings_field( 'auto_pill', __( 'Pill type', 'kobi-ai' ), array( __CLASS__, 'render_pill_field' ), self::PAGE, 'main', array( 'label_for' => 'kobi-ai-auto_pill' ) );
		add_settings_field( 'lifetime', __( 'Update results after', 'kobi-ai' ), array( __CLASS__, 'render_lifetime_field' ), self::PAGE, 'main', array( 'label_for' => 'kobi-ai-lifetime' ) );
	}

	/**
	 * Cleans submitted settings.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input      = is_array( $input ) ? $input : array();
		$typed      = is_string( $input['repository'] ?? null ) ? trim( $input['repository'] ) : '';
		$repository = Client::parse_repository( $typed );
		$lifetime   = absint( $input['lifetime'] ?? 0 );

		if ( '' !== $typed && ! $repository ) {
			self::add_notice( 'repository', __( 'The default repository was not changed. Enter a GitHub repository, such as owner/repo.', 'kobi-ai' ) );
			$repository = self::get( 'repository' );
		}
		$position = $input['auto_position'] ?? '';
		$display  = $input['auto_display'] ?? '';
		$pill     = $input['auto_pill'] ?? '';
		if ( ! $repository && in_array( $display, array( 'badge', 'card' ), true ) && in_array( $position, array( 'before', 'after' ), true ) ) {
			self::add_notice( 'auto_position', __( 'Enter a default repository to show its badge or card on all blog posts.', 'kobi-ai' ), 'warning' );
		}
		return array(
			'repository'    => $repository,
			'auto_position' => in_array( $position, array_keys( self::positions() ), true ) ? $position : self::DEFAULTS['auto_position'],
			'auto_display'  => in_array( $display, array_keys( self::displays() ), true ) ? $display : self::DEFAULTS['auto_display'],
			'auto_pill'     => in_array( $pill, array_keys( Post_Facts::pills() ), true ) ? $pill : self::DEFAULTS['auto_pill'],
			'lifetime'      => array_key_exists( $lifetime, self::lifetimes() ) ? $lifetime : self::DEFAULTS['lifetime'],
		);
	}

	/**
	 * Adds a settings message once. WordPress cleans a setting twice the first time it is saved.
	 *
	 * @param string $code    Message code.
	 * @param string $message Plain text.
	 * @param string $type    error or warning.
	 */
	private static function add_notice( $code, $message, $type = 'error' ) {
		if ( ! in_array( $code, wp_list_pluck( get_settings_errors( self::OPTION ), 'code' ), true ) ) {
			add_settings_error( self::OPTION, $code, $message, $type );
		}
	}

	/**
	 * Repository field.
	 */
	public static function render_repository_field() {
		printf(
			'<input type="text" class="regular-text" id="kobi-ai-repository" name="%s[repository]" value="%s" placeholder="owner/repo" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="kobi-ai-repository-help">',
			esc_attr( self::OPTION ),
			esc_attr( self::get( 'repository' ) )
		);
		printf(
			'<p class="description" id="kobi-ai-repository-help">%s</p>',
			esc_html__( 'A public GitHub repository, used wherever a block or shortcode does not name one.', 'kobi-ai' )
		);
	}

	/**
	 * Cache lifetime field.
	 */
	public static function render_lifetime_field() {
		self::render_select( 'lifetime', self::lifetimes() );
	}

	/**
	 * Field for showing Kobi on every blog post.
	 */
	public static function render_position_field() {
		self::render_select( 'auto_position', self::positions(), 'kobi-ai-auto_position-help' );
		printf(
			'<p class="description" id="kobi-ai-auto_position-help">%s</p>',
			esc_html__( 'Appears when a visitor opens a post. Kobi never appears twice in the same form.', 'kobi-ai' )
		);
	}

	/**
	 * Field for what to show on every blog post.
	 */
	public static function render_display_field() {
		self::render_select( 'auto_display', self::displays(), 'kobi-ai-auto_display-help' );
		printf(
			'<p class="description" id="kobi-ai-auto_display-help">%s</p>',
			esc_html__( 'The reading pill describes the post that it is on. The badge and card show the default repository.', 'kobi-ai' )
		);
	}

	/**
	 * Field for the kind of reading pill.
	 */
	public static function render_pill_field() {
		self::render_select( 'auto_pill', Post_Facts::pills(), 'kobi-ai-auto_pill-help' );
		printf(
			'<p class="description" id="kobi-ai-auto_pill-help">%s</p>',
			esc_html__( 'For the reading pill. A post is certified when its author has stated the AI use and it links to at least one source. Otherwise the pill says "Needs review". Kobi does not check whether the post is accurate.', 'kobi-ai' )
		);
	}

	/**
	 * A select element for a setting.
	 *
	 * @param string $name        Setting name.
	 * @param array  $choices     Labels by value.
	 * @param string $description ID of the element that describes the field.
	 */
	private static function render_select( $name, $choices, $description = '' ) {
		printf( '<select id="kobi-ai-%1$s" name="%2$s[%1$s]" aria-describedby="%3$s">', esc_attr( $name ), esc_attr( self::OPTION ), esc_attr( $description ) );
		foreach ( $choices as $value => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( self::get( $name ), $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Settings screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p>
				<?php esc_html_e( 'Add the Kobi Certificate block to a post, page or template, or use this shortcode:', 'kobi-ai' ); ?>
				<code>[<?php echo esc_html( Renderer::SHORTCODE ); ?> repository="owner/repo" display="card"]</code>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: link to the Kobi privacy policy. */
					esc_html__( 'Your server sends the repository name to Kobi to get its results. Visitors never contact Kobi unless they follow a certificate link. %s', 'kobi-ai' ),
					sprintf( '<a href="%s">%s</a>', esc_url( Client::service_url() . '/privacy' ), esc_html__( 'Kobi privacy policy', 'kobi-ai' ) )
				);
				?>
			</p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<?php if ( self::get( 'repository' ) ) : ?>
				<h2><?php esc_html_e( 'Preview', 'kobi-ai' ); ?></h2>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer returns escaped HTML.
				echo '<p>' . Renderer::render( array() ) . '</p>' . Renderer::render( array( 'display' => 'card' ) );
				?>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Cached results', 'kobi-ai' ); ?></h2>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::CLEAR_ACTION ); ?>">
				<?php
				wp_nonce_field( self::CLEAR_ACTION );
				submit_button( __( 'Clear cached results', 'kobi-ai' ), 'secondary', 'kobi-ai-clear', false );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handles the "Clear cached results" button.
	 */
	public static function clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'kobi-ai' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::CLEAR_ACTION );
		Client::clear_cache();

		// The same hand-over that options.php uses to show a message after its redirect.
		add_settings_error( self::OPTION, 'cleared', __( 'Cached results cleared.', 'kobi-ai' ), 'success' );
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&settings-updated=true' ) );
		exit;
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function add_action_link( $links ) {
		$link = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ), esc_html__( 'Settings', 'kobi-ai' ) );
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Suggests text for the site's privacy policy.
	 */
	public static function add_privacy_text() {
		wp_add_privacy_policy_content(
			__( 'Kobi AI', 'kobi-ai' ),
			'<p>' . esc_html__( 'This site shows contribution certificates for GitHub repositories, supplied by Kobi. Our server requests them, so Kobi receives no information about visitors unless they follow a link to a certificate.', 'kobi-ai' ) . '</p>'
		);
	}
}
