<?php
/**
 * Plugin Name:       PCO Events Carousel
 * Plugin URI:        https://github.com/Fairview-Baptist-Tabernacle-Church/pco-events-carousel
 * Description:       Displays upcoming Planning Center Online events visible in Church Center as an interactive image carousel. Use the shortcode [pco_events_carousel] to embed it anywhere.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Brian Jones <brian@fairviewfamily.org>
 * Author URI:        https://www.fairviewfamily.org
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pco-events-carousel
 */

defined( 'ABSPATH' ) || exit;

define( 'PCO_CAROUSEL_VERSION', '1.0.0' );
define( 'PCO_CAROUSEL_PLUGIN_FILE', __FILE__ );
define( 'PCO_CAROUSEL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCO_CAROUSEL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ---------------------------------------------------------------------------
// Autoload classes
// ---------------------------------------------------------------------------

require_once PCO_CAROUSEL_PLUGIN_DIR . 'includes/class-pco-api.php';
require_once PCO_CAROUSEL_PLUGIN_DIR . 'includes/class-pco-admin.php';
require_once PCO_CAROUSEL_PLUGIN_DIR . 'includes/class-pco-shortcode.php';

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

add_action( 'plugins_loaded', 'pco_carousel_init' );

function pco_carousel_init() {
	PCO_Admin::get_instance();
	PCO_Shortcode::get_instance();
}

// ---------------------------------------------------------------------------
// Activation / deactivation
// ---------------------------------------------------------------------------

register_activation_hook( __FILE__, 'pco_carousel_activate' );
function pco_carousel_activate() {
	// Set sensible defaults on first activation.
	if ( ! get_option( 'pco_carousel_options' ) ) {
		add_option( 'pco_carousel_options', array(
			'app_id'          => '',
			'app_secret'      => '',
			'cache_minutes'   => 30,
			'max_events'      => 12,
			'autoplay'        => 1,
			'autoplay_speed'  => 5000,
			'show_summary'    => 1,
		) );
	}
}

register_deactivation_hook( __FILE__, 'pco_carousel_deactivate' );
function pco_carousel_deactivate() {
	delete_transient( 'pco_carousel_events' );
}
