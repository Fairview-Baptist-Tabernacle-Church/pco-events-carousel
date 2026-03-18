<?php
/**
 * Admin settings page for the PCO Events Carousel plugin.
 *
 * Registers a "PCO Events Carousel" submenu under Settings, renders the
 * options form, and handles saving / cache-clearing actions.
 *
 * @package PCO_Events_Carousel
 */

defined( 'ABSPATH' ) || exit;

class PCO_Admin {

	/** @var PCO_Admin|null */
	private static $instance = null;

	/** WordPress option name that stores all plugin settings. */
	const OPTION_NAME = 'pco_carousel_options';

	// -----------------------------------------------------------------------
	// Singleton
	// -----------------------------------------------------------------------

	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu',    array( $this, 'add_menu' ) );
		add_action( 'admin_init',    array( $this, 'register_settings' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'admin_post_pco_flush_cache', array( $this, 'handle_flush_cache' ) );
	}

	// -----------------------------------------------------------------------
	// Menu / settings registration
	// -----------------------------------------------------------------------

	public function add_menu(): void {
		add_options_page(
			__( 'PCO Events Carousel', 'pco-events-carousel' ),
			__( 'PCO Events Carousel', 'pco-events-carousel' ),
			'manage_options',
			'pco-events-carousel',
			array( $this, 'render_page' )
		);
	}

	public function register_settings(): void {
		register_setting(
			'pco_carousel_group',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_options' ),
			)
		);

		// ---- Section: API Credentials ----
		add_settings_section(
			'pco_credentials',
			__( 'Planning Center API Credentials', 'pco-events-carousel' ),
			array( $this, 'render_credentials_section' ),
			'pco-events-carousel'
		);

		add_settings_field(
			'app_id',
			__( 'Application ID', 'pco-events-carousel' ),
			array( $this, 'render_text_field' ),
			'pco-events-carousel',
			'pco_credentials',
			array( 'key' => 'app_id', 'type' => 'text' )
		);

		add_settings_field(
			'app_secret',
			__( 'Secret', 'pco-events-carousel' ),
			array( $this, 'render_text_field' ),
			'pco-events-carousel',
			'pco_credentials',
			array( 'key' => 'app_secret', 'type' => 'password' )
		);

		// ---- Section: Display Options ----
		add_settings_section(
			'pco_display',
			__( 'Display Options', 'pco-events-carousel' ),
			'__return_false',
			'pco-events-carousel'
		);

		add_settings_field(
			'max_events',
			__( 'Max Events to Show', 'pco-events-carousel' ),
			array( $this, 'render_number_field' ),
			'pco-events-carousel',
			'pco_display',
			array( 'key' => 'max_events', 'min' => 1, 'max' => 50, 'description' => __( 'Maximum number of upcoming events to display in the carousel.', 'pco-events-carousel' ) )
		);

		add_settings_field(
			'autoplay',
			__( 'Autoplay', 'pco-events-carousel' ),
			array( $this, 'render_checkbox_field' ),
			'pco-events-carousel',
			'pco_display',
			array( 'key' => 'autoplay', 'label' => __( 'Enable autoplay', 'pco-events-carousel' ) )
		);

		add_settings_field(
			'autoplay_speed',
			__( 'Autoplay Speed (ms)', 'pco-events-carousel' ),
			array( $this, 'render_number_field' ),
			'pco-events-carousel',
			'pco_display',
			array( 'key' => 'autoplay_speed', 'min' => 1000, 'max' => 30000, 'description' => __( 'Milliseconds between automatic slide transitions (e.g. 5000 = 5 seconds).', 'pco-events-carousel' ) )
		);

		add_settings_field(
			'show_summary',
			__( 'Show Summary', 'pco-events-carousel' ),
			array( $this, 'render_checkbox_field' ),
			'pco-events-carousel',
			'pco_display',
			array( 'key' => 'show_summary', 'label' => __( 'Overlay summary information for events on the carousel.', 'pco-events-carousel' ) )
		);

		// ---- Section: Caching ----
		add_settings_section(
			'pco_cache',
			__( 'Caching', 'pco-events-carousel' ),
			'__return_false',
			'pco-events-carousel'
		);

		add_settings_field(
			'cache_minutes',
			__( 'Cache Duration (minutes)', 'pco-events-carousel' ),
			array( $this, 'render_number_field' ),
			'pco-events-carousel',
			'pco_cache',
			array( 'key' => 'cache_minutes', 'min' => 1, 'max' => 1440, 'description' => __( 'How long to cache the event list before re-fetching from Planning Center. Lower values are more up-to-date but use more API calls.', 'pco-events-carousel' ) )
		);
	}

	// -----------------------------------------------------------------------
	// Sanitization
	// -----------------------------------------------------------------------

	public function sanitize_options( $input ): array {
		$clean = array();

		$clean['app_id']         = sanitize_text_field( $input['app_id']        ?? '' );
		$clean['app_secret']     = sanitize_text_field( $input['app_secret']     ?? '' );
		$clean['max_events']     = min( 50, max( 1,    intval( $input['max_events']     ?? 12    ) ) );
		$clean['cache_minutes']  = min( 1440, max( 1,  intval( $input['cache_minutes']  ?? 30    ) ) );
		$clean['autoplay']       = ! empty( $input['autoplay'] ) ? 1 : 0;
		$clean['autoplay_speed'] = min( 30000, max( 1000, intval( $input['autoplay_speed'] ?? 5000 ) ) );
		$clean['show_summary']   = ! empty( $input['show_summary'] ) ? 1 : 0;

		// Flush the cache whenever settings are saved so changes take effect immediately.
		PCO_API::get_instance()->flush_cache();

		return $clean;
	}

	// -----------------------------------------------------------------------
	// Field renderers
	// -----------------------------------------------------------------------

	public function render_credentials_section(): void {
		echo '<p>' . wp_kses_post( sprintf(
			/* translators: %s URL to Planning Center developer portal */
			__( 'Enter your Personal Access Token credentials from the <a href="%s" target="_blank" rel="noopener noreferrer">Planning Center developer portal</a>.', 'pco-events-carousel' ),
			'https://api.planningcenteronline.com/oauth/applications'
		) ) . '</p>';
	}

	public function render_text_field( array $args ): void {
		$opts  = get_option( self::OPTION_NAME, array() );
		$key   = $args['key'];
		$type  = $args['type'] ?? 'text';
		$value = $opts[ $key ] ?? '';
		$name  = esc_attr( self::OPTION_NAME . '[' . $key . ']' );
		$id    = esc_attr( 'pco_' . $key );

		printf(
			'<input type="%s" id="%s" name="%s" value="%s" class="regular-text" autocomplete="off" />',
			esc_attr( $type ),
			$id,
			$name,
			esc_attr( $value )
		);
	}

	public function render_number_field( array $args ): void {
		$opts  = get_option( self::OPTION_NAME, array() );
		$key   = $args['key'];
		$value = $opts[ $key ] ?? '';
		$name  = esc_attr( self::OPTION_NAME . '[' . $key . ']' );
		$id    = esc_attr( 'pco_' . $key );
		$min   = isset( $args['min'] ) ? ' min="' . intval( $args['min'] ) . '"' : '';
		$max   = isset( $args['max'] ) ? ' max="' . intval( $args['max'] ) . '"' : '';
		$desc  = $args['description'] ?? '';

		printf(
			'<input type="number" id="%s" name="%s" value="%s" class="small-text"%s%s />',
			$id,
			$name,
			esc_attr( $value ),
			$min,
			$max
		);

		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
	}

	public function render_checkbox_field( array $args ): void {
		$opts    = get_option( self::OPTION_NAME, array() );
		$key     = $args['key'];
		$checked = ! empty( $opts[ $key ] ) ? ' checked="checked"' : '';
		$name    = esc_attr( self::OPTION_NAME . '[' . $key . ']' );
		$id      = esc_attr( 'pco_' . $key );
		$label   = $args['label'] ?? '';

		printf(
			'<label><input type="checkbox" id="%s" name="%s" value="1"%s /> %s</label>',
			$id,
			$name,
			$checked,
			esc_html( $label )
		);
	}

	// -----------------------------------------------------------------------
	// Page render
	// -----------------------------------------------------------------------

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PCO Events Carousel', 'pco-events-carousel' ); ?></h1>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'pco_carousel_group' );
				do_settings_sections( 'pco-events-carousel' );
				submit_button();
				?>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Cache Management', 'pco-events-carousel' ); ?></h2>
			<p><?php esc_html_e( 'Clear the cached event list to force an immediate refresh from Planning Center.', 'pco-events-carousel' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'pco_flush_cache', 'pco_nonce' ); ?>
				<input type="hidden" name="action" value="pco_flush_cache" />
				<?php submit_button( __( 'Clear Event Cache', 'pco-events-carousel' ), 'secondary' ); ?>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Usage', 'pco-events-carousel' ); ?></h2>
			<p>
				<?php esc_html_e( 'Add the following shortcode to any page, post, or widget:', 'pco-events-carousel' ); ?>
			</p>
			<code>[pco_events_carousel]</code>

			<h3><?php esc_html_e( 'Shortcode Attributes', 'pco-events-carousel' ); ?></h3>
			<table class="widefat" style="max-width:700px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Attribute', 'pco-events-carousel' ); ?></th>
						<th><?php esc_html_e( 'Default', 'pco-events-carousel' ); ?></th>
						<th><?php esc_html_e( 'Description', 'pco-events-carousel' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>max_events</code></td>
						<td><?php echo esc_html( get_option( self::OPTION_NAME )['max_events'] ?? 12 ); ?></td>
						<td><?php esc_html_e( 'Override the maximum number of events.', 'pco-events-carousel' ); ?></td>
					</tr>
					<tr>
						<td><code>autoplay</code></td>
						<td><code>true</code> / <code>false</code></td>
						<td><?php esc_html_e( 'Override the autoplay setting.', 'pco-events-carousel' ); ?></td>
					</tr>
					<tr>
						<td><code>autoplay_speed</code></td>
						<td><?php echo esc_html( get_option( self::OPTION_NAME )['autoplay_speed'] ?? 5000 ); ?></td>
						<td><?php esc_html_e( 'Override autoplay speed in milliseconds.', 'pco-events-carousel' ); ?></td>
					</tr>
					<tr>
						<td><code>show_summary</code></td>
						<td><code>true</code> / <code>false</code></td>
						<td><?php esc_html_e( 'Override the setting to show event summaries on the carousel.', 'pco-events-carousel' ); ?></td>
					</tr>
				</tbody>
			</table>
			<p><?php esc_html_e( 'Example:', 'pco-events-carousel' ); ?> <code>[pco_events_carousel max_events="6" autoplay="false"]</code></p>
		</div>
		<?php
	}

	// -----------------------------------------------------------------------
	// Admin notice helpers
	// -----------------------------------------------------------------------

	public function admin_notices(): void {
		if ( ! isset( $_GET['pco_cache_flushed'] ) ) {
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>' .
			esc_html__( 'PCO Events Carousel: event cache cleared.', 'pco-events-carousel' ) .
			'</p></div>';
	}

	// -----------------------------------------------------------------------
	// Cache flush handler
	// -----------------------------------------------------------------------

	public function handle_flush_cache(): void {
		if (
			! current_user_can( 'manage_options' ) ||
			! isset( $_POST['pco_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pco_nonce'] ) ), 'pco_flush_cache' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'pco-events-carousel' ) );
		}

		PCO_API::get_instance()->flush_cache();
		wp_redirect( add_query_arg( 'pco_cache_flushed', '1', wp_get_referer() ) );
		exit;
	}
}
