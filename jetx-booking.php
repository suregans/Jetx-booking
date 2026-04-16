<?php

namespace JetX\Booking;
/**
 * Plugin Name: JetX Booking
 * Description: A custom booking system integrated with Google Calendar and Google Meet.
 * Version: 1.0.0
 * Author: JetX Media
 * Text Domain: jetx-booking
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'JETX_BOOKING_VERSION', '1.0.1' );
define( 'JETX_BOOKING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JETX_BOOKING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );


use JetX\Booking\Admin;
use JetX\Booking\Google_API;
use JetX\Booking\Frontend;

require_once JETX_BOOKING_PLUGIN_DIR . 'includes/class-jetx-booking-admin.php';
require_once JETX_BOOKING_PLUGIN_DIR . 'includes/class-jetx-booking-google-api.php';
require_once JETX_BOOKING_PLUGIN_DIR . 'includes/class-jetx-booking-frontend.php';

class Plugin {

    public static function activate() {
        // Perform activation tasks, e.g., create database tables if needed
        // For now, no specific activation tasks are required beyond ensuring Composer dependencies.
    }

    public static function deactivate() {
        // Perform deactivation tasks, e.g., clean up transients
        delete_transient( 'jetx_booking_oauth_success' );
        delete_transient( 'jetx_booking_oauth_error' );
    }

    public function __construct() {
        add_action( 'admin_init', array( $this, 'handle_oauth_redirect' ) );
        new Admin();
        new Frontend();
    }

    public function handle_oauth_redirect() {
        if ( isset( $_GET['code'] ) && isset( $_GET['page'] ) && $_GET['page'] === 'jetx-booking' && is_admin() ) {
            $google_api = new Google_API();
            $google_api->handle_oauth_callback( sanitize_text_field( $_GET['code'] ) );
        }
    }
}

new Plugin();

// Register activation and deactivation hooks
register_activation_hook( __FILE__, array( __NAMESPACE__ . '\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( __NAMESPACE__ . '\Plugin', 'deactivate' ) );


