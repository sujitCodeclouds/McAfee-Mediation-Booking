<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers the mcafee_booking custom post type and installs the
 * bookings database table on activation.
 */
class McAfee_Booking_CPT {

    public static function init() {
        add_action( 'init', [ __CLASS__, 'register_post_type' ] );
    }

    /* ------------------------------------------------------------------ */
    /* CPT                                                                  */
    /* ------------------------------------------------------------------ */
    public static function register_post_type() {
        register_post_type( 'mcafee_neutral', [
            'label'               => __( 'Neutrals', 'mcafee-booking' ),
            'labels'              => [
                'name'          => __( 'Neutrals', 'mcafee-booking' ),
                'singular_name' => __( 'Neutral', 'mcafee-booking' ),
                'add_new_item'  => __( 'Add New Neutral', 'mcafee-booking' ),
                'edit_item'     => __( 'Edit Neutral', 'mcafee-booking' ),
            ],
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => 'mcafee-booking',
            'supports'            => [ 'title', 'thumbnail', 'editor' ],
            'menu_icon'           => 'dashicons-businessman',
        ] );
    }

    /* ------------------------------------------------------------------ */
    /* DB table: wp_mcafee_bookings                                         */
    /* ------------------------------------------------------------------ */
    public static function create_db_table() {
        global $wpdb;
        $table   = $wpdb->prefix . 'mcafee_bookings';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            neutral_id    BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            booking_date  DATE               NOT NULL,
            booking_time  VARCHAR(10)        NOT NULL DEFAULT '',
            first_name    VARCHAR(100)       NOT NULL DEFAULT '',
            last_name     VARCHAR(100)       NOT NULL DEFAULT '',
            email         VARCHAR(200)       NOT NULL DEFAULT '',
            phone         VARCHAR(50)        NOT NULL DEFAULT '',
            case_type     VARCHAR(100)       NOT NULL DEFAULT '',
            case_number   VARCHAR(100)       NOT NULL DEFAULT '',
            notes         TEXT               NOT NULL,
            status        VARCHAR(20)        NOT NULL DEFAULT 'pending',
            created_at    DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY   (id),
            KEY neutral_id   (neutral_id),
            KEY booking_date (booking_date),
            KEY status       (status)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }
}
