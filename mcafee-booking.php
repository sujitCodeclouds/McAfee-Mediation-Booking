<?php
/**
 * Plugin Name: McAfee Mediation Booking
 * Description: Multi-step mediation scheduling form with calendar picker and user details.
 * Version:     1.0.0
 * Author:      CC McAfee Mediation
 * License:     GPL-2.0+
 * Text Domain: mcafee-booking
 */

defined( 'ABSPATH' ) || exit;

define( 'MCAFEE_BOOKING_VERSION', '1.0.0' );
define( 'MCAFEE_BOOKING_DIR',     plugin_dir_path( __FILE__ ) );
define( 'MCAFEE_BOOKING_URL',     plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------ */
/* Autoload core files                                                  */
/* ------------------------------------------------------------------ */
require_once MCAFEE_BOOKING_DIR . 'includes/class-mcafee-booking-cpt.php';
require_once MCAFEE_BOOKING_DIR . 'includes/class-mcafee-booking-ajax.php';
require_once MCAFEE_BOOKING_DIR . 'includes/class-mcafee-booking-shortcode.php';
require_once MCAFEE_BOOKING_DIR . 'includes/class-mcafee-booking-admin.php';

/* ------------------------------------------------------------------ */
/* Boot                                                                 */
/* ------------------------------------------------------------------ */
add_action( 'plugins_loaded', function () {
    McAfee_Booking_CPT::init();
    McAfee_Booking_Ajax::init();
    McAfee_Booking_Shortcode::init();
    McAfee_Booking_Admin::init();
} );

/* ------------------------------------------------------------------ */
/* Activation / deactivation                                            */
/* ------------------------------------------------------------------ */
register_activation_hook( __FILE__, function () {
    McAfee_Booking_CPT::register_post_type();
    flush_rewrite_rules();
    McAfee_Booking_CPT::create_db_table();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
