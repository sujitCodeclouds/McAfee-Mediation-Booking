<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin menu, settings page, and bookings list table.
 */
class McAfee_Booking_Admin {

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin' ] );
    }

    /* ------------------------------------------------------------------ */
    /* Menus                                                                */
    /* ------------------------------------------------------------------ */
    public static function register_menus() {
        add_menu_page(
            __( 'McAfee Booking', 'mcafee-booking' ),
            __( 'McAfee Booking', 'mcafee-booking' ),
            'manage_options',
            'mcafee-booking',
            [ __CLASS__, 'page_bookings' ],
            'dashicons-calendar-alt',
            30
        );

        add_submenu_page(
            'mcafee-booking',
            __( 'All Bookings', 'mcafee-booking' ),
            __( 'All Bookings', 'mcafee-booking' ),
            'manage_options',
            'mcafee-booking',
            [ __CLASS__, 'page_bookings' ]
        );

        add_submenu_page(
            'mcafee-booking',
            __( 'Neutrals', 'mcafee-booking' ),
            __( 'Neutrals', 'mcafee-booking' ),
            'manage_options',
            'edit.php?post_type=mcafee_neutral'
        );

        add_submenu_page(
            'mcafee-booking',
            __( 'Settings', 'mcafee-booking' ),
            __( 'Settings', 'mcafee-booking' ),
            'manage_options',
            'mcafee-booking-settings',
            [ __CLASS__, 'page_settings' ]
        );
    }

    /* ------------------------------------------------------------------ */
    /* Enqueue admin CSS/JS                                                 */
    /* ------------------------------------------------------------------ */
    public static function enqueue_admin( $hook ) {
        if ( strpos( $hook, 'mcafee-booking' ) === false ) {
            return;
        }
        wp_enqueue_style(
            'mcafee-booking-admin',
            MCAFEE_BOOKING_URL . 'assets/css/admin.css',
            [],
            MCAFEE_BOOKING_VERSION
        );
    }

    /* ------------------------------------------------------------------ */
    /* Bookings list page                                                   */
    /* ------------------------------------------------------------------ */
    public static function page_bookings() {
        global $wpdb;
        $table = $wpdb->prefix . 'mcafee_bookings';

        // Handle status change
        if ( isset( $_POST['mcafee_action'], $_POST['booking_id'], $_POST['_wpnonce'] ) ) {
            if ( wp_verify_nonce( $_POST['_wpnonce'], 'mcafee_booking_action' ) ) {
                $new_status = sanitize_text_field( $_POST['mcafee_action'] );
                $bid        = absint( $_POST['booking_id'] );
                if ( in_array( $new_status, [ 'confirmed', 'cancelled', 'pending' ], true ) ) {
                    $wpdb->update( $table, [ 'status' => $new_status ], [ 'id' => $bid ] );
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Status updated.', 'mcafee-booking' ) . '</p></div>';
                }
            }
        }

        $filter_status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
        $where         = $filter_status ? $wpdb->prepare( 'WHERE status = %s', $filter_status ) : '';
        $bookings      = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY booking_date DESC, id DESC" );
        ?>
        <div class="wrap mcafee-admin-wrap">
            <h1><?php esc_html_e( 'McAfee Mediation – Bookings', 'mcafee-booking' ); ?></h1>

            <ul class="subsubsub">
                <li><a href="?page=mcafee-booking" <?php echo ( ! $filter_status ? 'class="current"' : '' ); ?>><?php esc_html_e( 'All', 'mcafee-booking' ); ?></a> |</li>
                <li><a href="?page=mcafee-booking&status=pending"   <?php echo ( $filter_status === 'pending'   ? 'class="current"' : '' ); ?>><?php esc_html_e( 'Pending', 'mcafee-booking' ); ?></a> |</li>
                <li><a href="?page=mcafee-booking&status=confirmed" <?php echo ( $filter_status === 'confirmed' ? 'class="current"' : '' ); ?>><?php esc_html_e( 'Confirmed', 'mcafee-booking' ); ?></a> |</li>
                <li><a href="?page=mcafee-booking&status=cancelled" <?php echo ( $filter_status === 'cancelled' ? 'class="current"' : '' ); ?>><?php esc_html_e( 'Cancelled', 'mcafee-booking' ); ?></a></li>
            </ul>

            <table class="wp-list-table widefat fixed striped mcafee-bookings-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'ID', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Date', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Name', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Email', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Phone', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Case Type', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Neutral', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'mcafee-booking' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'mcafee-booking' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( empty( $bookings ) ) : ?>
                    <tr><td colspan="10"><?php esc_html_e( 'No bookings found.', 'mcafee-booking' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $bookings as $b ) :
                        $neutral_name = $b->neutral_id ? get_the_title( $b->neutral_id ) : '—';
                        $status_class = 'status-' . esc_attr( $b->status );
                    ?>
                    <tr>
                        <td><?php echo absint( $b->id ); ?></td>
                        <td><?php echo esc_html( $b->booking_date ); ?></td>
                        <td><?php echo esc_html( $b->booking_time ); ?></td>
                        <td><?php echo esc_html( $b->first_name . ' ' . $b->last_name ); ?></td>
                        <td><a href="mailto:<?php echo esc_attr( $b->email ); ?>"><?php echo esc_html( $b->email ); ?></a></td>
                        <td><?php echo esc_html( $b->phone ); ?></td>
                        <td><?php echo esc_html( $b->case_type ); ?></td>
                        <td><?php echo esc_html( $neutral_name ); ?></td>
                        <td><span class="booking-status <?php echo $status_class; ?>"><?php echo esc_html( ucfirst( $b->status ) ); ?></span></td>
                        <td>
                            <form method="post" style="display:inline">
                                <?php wp_nonce_field( 'mcafee_booking_action' ); ?>
                                <input type="hidden" name="booking_id" value="<?php echo absint( $b->id ); ?>">
                                <?php if ( $b->status !== 'confirmed' ) : ?>
                                    <button name="mcafee_action" value="confirmed" class="button button-small button-primary"><?php esc_html_e( 'Confirm', 'mcafee-booking' ); ?></button>
                                <?php endif; ?>
                                <?php if ( $b->status !== 'cancelled' ) : ?>
                                    <button name="mcafee_action" value="cancelled" class="button button-small"><?php esc_html_e( 'Cancel', 'mcafee-booking' ); ?></button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /* Settings page                                                        */
    /* ------------------------------------------------------------------ */
    public static function page_settings() {
        if ( isset( $_POST['mcafee_settings_nonce'] ) && wp_verify_nonce( $_POST['mcafee_settings_nonce'], 'mcafee_save_settings' ) ) {
            update_option( 'mcafee_booking_time_slots',     sanitize_textarea_field( $_POST['time_slots'] ?? '' ) );
            update_option( 'mcafee_booking_advance_days',   absint( $_POST['advance_days'] ?? 1 ) );
            update_option( 'mcafee_booking_future_months',  absint( $_POST['future_months'] ?? 3 ) );
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'mcafee-booking' ) . '</p></div>';
        }

        $time_slots    = get_option( 'mcafee_booking_time_slots',    "9:00 AM\n10:00 AM\n11:00 AM\n1:00 PM\n2:00 PM\n3:00 PM\n4:00 PM" );
        $advance_days  = get_option( 'mcafee_booking_advance_days',  1 );
        $future_months = get_option( 'mcafee_booking_future_months', 3 );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'McAfee Booking – Settings', 'mcafee-booking' ); ?></h1>
            <form method="post">
                <?php wp_nonce_field( 'mcafee_save_settings', 'mcafee_settings_nonce' ); ?>
                <table class="form-table">
                    <tr>
                        <th><?php esc_html_e( 'Available Time Slots', 'mcafee-booking' ); ?></th>
                        <td>
                            <textarea name="time_slots" rows="10" cols="20" class="large-text"><?php echo esc_textarea( $time_slots ); ?></textarea>
                            <p class="description"><?php esc_html_e( 'One time slot per line.', 'mcafee-booking' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Minimum Advance Days', 'mcafee-booking' ); ?></th>
                        <td><input type="number" name="advance_days" value="<?php echo absint( $advance_days ); ?>" min="0" max="30" class="small-text"></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Bookable Future Months', 'mcafee-booking' ); ?></th>
                        <td><input type="number" name="future_months" value="<?php echo absint( $future_months ); ?>" min="1" max="12" class="small-text"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <hr>
            <h2><?php esc_html_e( 'Shortcode', 'mcafee-booking' ); ?></h2>
            <p><?php esc_html_e( 'Add the booking form to any page or post:', 'mcafee-booking' ); ?></p>
            <code>[mcafee_booking]</code>
            <br><br>
            <code>[mcafee_booking title="Schedule Your Session" subtitle="Pick a time that works for you."]</code>
        </div>
        <?php
    }
}
