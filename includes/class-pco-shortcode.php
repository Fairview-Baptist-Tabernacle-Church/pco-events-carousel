<?php
/**
 * Shortcode handler for [pco_events_carousel].
 *
 * Enqueues assets and renders the carousel HTML. Shortcode attributes let
 * editors override the global plugin settings per-instance.
 *
 * @package PCO_Events_Carousel
 */

defined( 'ABSPATH' ) || exit;

class PCO_Shortcode {

	/** @var PCO_Shortcode|null */
	private static $instance = null;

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
		add_shortcode( 'pco_events_carousel', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	// -----------------------------------------------------------------------
	// Asset registration
	// -----------------------------------------------------------------------

	public function register_assets(): void {
		wp_register_style(
			'pco-carousel',
			PCO_CAROUSEL_PLUGIN_URL . 'assets/css/pco-carousel.css',
			array(),
			PCO_CAROUSEL_VERSION
		);

		wp_register_script(
			'pco-carousel',
			PCO_CAROUSEL_PLUGIN_URL . 'assets/js/pco-carousel.js',
			array(),
			PCO_CAROUSEL_VERSION,
			true  // load in footer
		);
	}

	// -----------------------------------------------------------------------
	// Shortcode renderer
	// -----------------------------------------------------------------------

	/**
	 * Render the carousel shortcode.
	 *
	 * Supported attributes:
	 *   max_events      – integer, overrides global setting
	 *   autoplay        – "true"|"false"|"1"|"0", overrides global setting
	 *   autoplay_speed  – integer (ms), overrides global setting
	 *   show_summary    – "true"|"false"|"1"|"0", overrides global setting
	 *
	 * @param array|string $atts Raw shortcode attributes.
	 * @return string HTML output.
	 */
	public function render( $atts ): string {
		$opts = get_option( 'pco_carousel_options', array() );

		$atts = shortcode_atts(
			array(
				'max_events'     => $opts['max_events']     ?? 12,
				'autoplay'       => $opts['autoplay']       ?? 1,
				'autoplay_speed' => $opts['autoplay_speed'] ?? 5000,
				'show_summary'   => $opts['show_summary']   ?? 1,
			),
			$atts,
			'pco_events_carousel'
		);

		// Normalise types.
		$max_events     = max( 1, intval( $atts['max_events'] ) );
		$autoplay       = filter_var( $atts['autoplay'], FILTER_VALIDATE_BOOLEAN );
		$autoplay_speed = max( 500, intval( $atts['autoplay_speed'] ) );
		$show_summary   = filter_var( $atts['show_summary'], FILTER_VALIDATE_BOOLEAN );
		
		// Fetch events.
		$events = PCO_API::get_instance()->get_upcoming_events();

		if ( is_wp_error( $events ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="pco-carousel-error">' . esc_html( $events->get_error_message() ) . '</p>';
			}
			return '';
		}

		// Respect per-shortcode max_events (API client already applied the global max,
		// but a shortcode may request fewer).
		$events = array_slice( $events, 0, $max_events );

		if ( empty( $events ) ) {
			return '<p class="pco-carousel-empty">' . esc_html__( 'No upcoming events found.', 'pco-events-carousel' ) . '</p>';
		}

		// Enqueue assets only when the shortcode is actually used.
		wp_enqueue_style( 'pco-carousel' );
		wp_enqueue_script( 'pco-carousel' );

		// Unique ID so multiple carousels on one page don't conflict.
		static $instance_count = 0;
		$instance_count++;
		$carousel_id = 'pco-carousel-' . $instance_count;

		ob_start();
		include PCO_CAROUSEL_PLUGIN_DIR . 'templates/carousel.php';
		return ob_get_clean();
	}
}
