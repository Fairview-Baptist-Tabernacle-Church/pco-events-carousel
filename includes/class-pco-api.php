<?php
/**
 * Planning Center Online – Calendar API client.
 *
 * Fetches upcoming events that are visible in Church Center, caches the
 * result as a WordPress transient, and exposes a single public method:
 *   PCO_API::get_instance()->get_upcoming_events()
 *
 * @package PCO_Events_Carousel
 */

defined( 'ABSPATH' ) || exit;

class PCO_API {

	/** @var PCO_API|null Singleton instance. */
	private static $instance = null;

	/** Base URL for the Planning Center Calendar v2 API. */
	const API_BASE = 'https://api.planningcenteronline.com/calendar/v2';

	/** Transient key used for caching. */
	const TRANSIENT_KEY = 'pco_carousel_events';

	// -----------------------------------------------------------------------
	// Singleton
	// -----------------------------------------------------------------------

	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	// -----------------------------------------------------------------------
	// Public API
	// -----------------------------------------------------------------------

	/**
	 * Return upcoming Church-Center-visible events, using a cached copy when
	 * available. Returns an array of normalised event objects or WP_Error.
	 *
	 * @return array|WP_Error
	 */
	public function get_upcoming_events() {
		$opts = get_option( 'pco_carousel_options', array() );

		// Validate credentials before making any request.
		if ( empty( $opts['app_id'] ) || empty( $opts['app_secret'] ) ) {
			return new WP_Error(
				'pco_missing_credentials',
				__( 'Planning Center API credentials are not configured. Visit Settings → PCO Events Carousel.', 'pco-events-carousel' )
			);
		}

		// Return cached data if available.
		$cached = get_transient( self::TRANSIENT_KEY );
		if ( false !== $cached ) {
			return $cached;
		}

		$events = $this->fetch_events( $opts );

		if ( is_wp_error( $events ) ) {
			return $events;
		}

		// Cache for the configured number of minutes.
		$ttl = max( 1, intval( $opts['cache_minutes'] ?? 30 ) );
		set_transient( self::TRANSIENT_KEY, $events, $ttl * MINUTE_IN_SECONDS );

		return $events;
	}

	/**
	 * Clear the event cache. Called from the admin page and on deactivation.
	 */
	public function flush_cache(): void {
		delete_transient( self::TRANSIENT_KEY );
	}

	// -----------------------------------------------------------------------
	// Private helpers
	// -----------------------------------------------------------------------

	/**
	 * Fetch events from the PCO API and normalise them.
	 *
	 * Strategy:
	 *  1. Hit /event_instances with filter=future&include=event, ordered by
	 *     starts_at. The API returns only upcoming instances and sideloads the
	 *     parent Event for each.
	 *  2. Build a lookup of included Event objects keyed by event ID.
	 *  3. Iterate instances; skip any whose parent event is not visible in
	 *     Church Center. For each remaining event, keep only the earliest
	 *     upcoming instance (first occurrence wins because results are already
	 *     ordered by starts_at).
	 *  4. Respect max_events setting.
	 *
	 * @param array $opts Plugin options.
	 * @return array|WP_Error
	 */
	private function fetch_events( array $opts ) {
		$max_events = max( 1, intval( $opts['max_events'] ?? 12 ) );

		$url = add_query_arg(
			array(
				'filter'   => 'future',
				'include'  => 'event',
				'order'    => 'starts_at',
				'per_page' => 100,
			),
			self::API_BASE . '/event_instances'
		);

		$response = $this->request( $url, $opts );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$instances = $response['data']     ?? array();
		$included  = $response['included'] ?? array();

		// Build a lookup: event_id → event attributes.
		$event_map = array();
		foreach ( $included as $item ) {
			if ( ( $item['type'] ?? '' ) === 'Event' ) {
				$event_map[ $item['id'] ] = $item['attributes'] ?? array();
			}
		}

		// One normalised entry per event; keep the earliest upcoming instance.
		// Because the API returns instances ordered by starts_at, the first
		// instance we encounter for each event_id is already the earliest.
		$by_event = array();

		foreach ( $instances as $instance ) {
			$attrs    = $instance['attributes'] ?? array();
			$event_id = $instance['relationships']['event']['data']['id'] ?? null;

			if ( ! $event_id || ! isset( $event_map[ $event_id ] ) ) {
				continue;
			}

			$event_attrs = $event_map[ $event_id ];

			// Only show events visible in Church Center.
			if ( empty( $event_attrs['visible_in_church_center'] ) ) {
				continue;
			}

			// Only record the first (earliest) instance per event.
			if ( isset( $by_event[ $event_id ] ) ) {
				continue;
			}

			// Prefer published_starts_at (the public-facing time) over starts_at.
			$next_start = $attrs['published_starts_at'] ?? $attrs['starts_at'] ?? null;

			if ( ! $next_start ) {
				continue;
			}

			// church_center_url is on the instance, not the event.
			$by_event[ $event_id ] = array(
				'id'                 => $event_id,
				'name'               => $event_attrs['name']        ?? '',
				'summary'            => $event_attrs['summary']      ?? '',
				'description'        => $event_attrs['description']  ?? '',
				'image_url'          => $event_attrs['image_url']    ?? '',
				'church_center_url'  => $attrs['church_center_url']  ?? '',
				'next_start'         => $next_start,
				'next_start_display' => $this->format_date( $next_start ),
			);
		}

		// array_values to re-index; results are already sorted by starts_at.
		return array_slice( array_values( $by_event ), 0, $max_events );
	}

	/**
	 * Make an authenticated GET request to the PCO API.
	 *
	 * @param string $url  Full URL with query string.
	 * @param array  $opts Plugin options (contains app_id / app_secret).
	 * @return array|WP_Error Decoded JSON body or error.
	 */
	private function request( string $url, array $opts ) {
		$credentials = base64_encode( $opts['app_id'] . ':' . $opts['app_secret'] );

		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . $credentials,
				'Accept'        => 'application/json',
				'User-Agent'    => 'PCO-Events-Carousel/' . PCO_CAROUSEL_VERSION . ' (WordPress/' . get_bloginfo( 'version' ) . ')',
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );

		if ( $status === 401 ) {
			return new WP_Error(
				'pco_unauthorized',
				__( 'Planning Center API returned 401 Unauthorized. Check your App ID and Secret.', 'pco-events-carousel' )
			);
		}

		if ( $status < 200 || $status >= 300 ) {
			return new WP_Error(
				'pco_api_error',
				sprintf(
					/* translators: %d HTTP status code */
					__( 'Planning Center API returned HTTP %d.', 'pco-events-carousel' ),
					$status
				)
			);
		}

		$decoded = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error(
				'pco_json_error',
				__( 'Failed to decode Planning Center API response.', 'pco-events-carousel' )
			);
		}

		return $decoded;
	}

	/**
	 * Format an ISO 8601 datetime string for display.
	 *
	 * @param string $iso ISO 8601 string.
	 * @return string Human-readable date/time using the site's timezone.
	 */
	private function format_date( string $iso ): string {
		try {
			$dt = new DateTime( $iso, new DateTimeZone( 'UTC' ) );
			$dt->setTimezone( wp_timezone() );
			return $dt->format( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
		} catch ( Exception $e ) {
			return $iso;
		}
	}
}
