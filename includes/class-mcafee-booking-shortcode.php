<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers [mcafee_booking] shortcode and enqueues front-end assets.
 */
class McAfee_Booking_Shortcode {

    public static function init() {
        add_shortcode( 'mcafee_booking', [ __CLASS__, 'render' ] );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
    }

    /* ------------------------------------------------------------------ */
    /* Enqueue                                                              */
    /* ------------------------------------------------------------------ */
    public static function enqueue() {
        global $post;
        // Only load on pages/posts that use the shortcode
        if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'mcafee_booking' ) ) {
            return;
        }

        wp_enqueue_style(
            'mcafee-booking',
            MCAFEE_BOOKING_URL . 'assets/css/booking.css',
            [],
            MCAFEE_BOOKING_VERSION
        );

        wp_enqueue_script(
            'mcafee-booking',
            MCAFEE_BOOKING_URL . 'assets/js/booking.js',
            [ 'jquery' ],
            MCAFEE_BOOKING_VERSION,
            true
        );

        wp_localize_script( 'mcafee-booking', 'McAfeeBooking', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'mcafee_booking_nonce' ),
            'i18n'    => [
                'select_neutral'  => __( 'Please select at least one neutral.', 'mcafee-booking' ),
                'select_date'     => __( 'Please select a date.', 'mcafee-booking' ),
                'select_time'     => __( 'Please select a time slot.', 'mcafee-booking' ),
                'fill_details'    => __( 'Please fill in all required fields.', 'mcafee-booking' ),
                'invalid_email'   => __( 'Please enter a valid email.', 'mcafee-booking' ),
                'submitting'      => __( 'Submitting…', 'mcafee-booking' ),
                'months'          => [ 'January','February','March','April','May','June','July','August','September','October','November','December' ],
                'days_short'      => [ 'Sun','Mon','Tue','Wed','Thu','Fri','Sat' ],
            ],
        ] );
    }

    /* ------------------------------------------------------------------ */
    /* Render shortcode                                                     */
    /* ------------------------------------------------------------------ */
    public static function render( $atts ) {
        $atts = shortcode_atts( [
            'title'    => __( 'Schedule Mediation Now', 'mcafee-booking' ),
            'subtitle' => __( 'Select a neutral mediator and choose your preferred date.', 'mcafee-booking' ),
        ], $atts, 'mcafee_booking' );

        ob_start();
        include MCAFEE_BOOKING_DIR . 'templates/form.php';
        return ob_get_clean();
    }
}
