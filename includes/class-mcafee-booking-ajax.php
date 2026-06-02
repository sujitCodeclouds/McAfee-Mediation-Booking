<?php
defined( 'ABSPATH' ) || exit;

/**
 * All AJAX endpoints for the booking form.
 */
class McAfee_Booking_Ajax {

    public static function init() {
        // Fetch neutrals list
        add_action( 'wp_ajax_mcafee_get_neutrals',        [ __CLASS__, 'get_neutrals' ] );
        add_action( 'wp_ajax_nopriv_mcafee_get_neutrals', [ __CLASS__, 'get_neutrals' ] );

        // Fetch booked dates for a neutral in a given month
        add_action( 'wp_ajax_mcafee_get_availability',        [ __CLASS__, 'get_availability' ] );
        add_action( 'wp_ajax_nopriv_mcafee_get_availability', [ __CLASS__, 'get_availability' ] );

        // Submit full booking
        add_action( 'wp_ajax_mcafee_submit_booking',        [ __CLASS__, 'submit_booking' ] );
        add_action( 'wp_ajax_nopriv_mcafee_submit_booking', [ __CLASS__, 'submit_booking' ] );
    }

    /* ------------------------------------------------------------------ */
    /* Get Neutrals                                                         */
    /* ------------------------------------------------------------------ */
    public static function get_neutrals() {
        check_ajax_referer( 'mcafee_booking_nonce', 'nonce' );

        $posts = get_posts( [
            'post_type'      => 'mcafee_neutral',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order title',
            'order'          => 'ASC',
        ] );

        $neutrals = array_map( function ( $p ) {
            return [
                'id'    => $p->ID,
                'name'  => get_the_title( $p ),
                'thumb' => get_the_post_thumbnail_url( $p, 'thumbnail' ) ?: '',
                'bio'   => wp_trim_words( $p->post_content, 20 ),
            ];
        }, $posts );

        wp_send_json_success( $neutrals );
    }

    /* ------------------------------------------------------------------ */
    /* Get Availability                                                     */
    /* ------------------------------------------------------------------ */
    public static function get_availability() {
        check_ajax_referer( 'mcafee_booking_nonce', 'nonce' );

        global $wpdb;

        $neutral_ids = isset( $_POST['neutral_ids'] ) ? array_map( 'absint', (array) $_POST['neutral_ids'] ) : [];
        $year        = absint( $_POST['year']  ?? date( 'Y' ) );
        $month       = absint( $_POST['month'] ?? date( 'n' ) );

        $table       = $wpdb->prefix . 'mcafee_bookings';
        $month_str   = sprintf( '%04d-%02d', $year, $month );

        // Build IN clause safely
        if ( empty( $neutral_ids ) ) {
            // All neutrals → return all bookings for that month
            $booked = $wpdb->get_col( $wpdb->prepare(
                "SELECT DISTINCT booking_date FROM {$table}
                 WHERE booking_date LIKE %s AND status != 'cancelled'",
                $month_str . '-%'
            ) );
        } else {
            $placeholders = implode( ',', array_fill( 0, count( $neutral_ids ), '%d' ) );
            $booked       = $wpdb->get_col( $wpdb->prepare(
                "SELECT DISTINCT booking_date FROM {$table}
                 WHERE neutral_id IN ({$placeholders})
                   AND booking_date LIKE %s
                   AND status != 'cancelled'",
                array_merge( $neutral_ids, [ $month_str . '-%' ] )
            ) );
        }

        wp_send_json_success( [ 'booked_dates' => $booked ] );
    }

    /* ------------------------------------------------------------------ */
    /* Submit Booking                                                       */
    /* ------------------------------------------------------------------ */
    public static function submit_booking() {
        check_ajax_referer( 'mcafee_booking_nonce', 'nonce' );

        // Sanitize
        $data = [
            'neutral_id'   => absint( $_POST['neutral_id']  ?? 0 ),
            'booking_date' => sanitize_text_field( $_POST['booking_date'] ?? '' ),
            'booking_time' => sanitize_text_field( $_POST['booking_time'] ?? '' ),
            'first_name'   => sanitize_text_field( $_POST['first_name']   ?? '' ),
            'last_name'    => sanitize_text_field( $_POST['last_name']    ?? '' ),
            'email'        => sanitize_email( $_POST['email']             ?? '' ),
            'phone'        => sanitize_text_field( $_POST['phone']        ?? '' ),
            'case_type'    => sanitize_text_field( $_POST['case_type']    ?? '' ),
            'case_number'  => sanitize_text_field( $_POST['case_number']  ?? '' ),
            'notes'        => sanitize_textarea_field( $_POST['notes']    ?? '' ),
            'status'       => 'pending',
        ];

        // Basic validation
        $required = [ 'neutral_id', 'booking_date', 'first_name', 'last_name', 'email' ];
        foreach ( $required as $field ) {
            if ( empty( $data[ $field ] ) ) {
                wp_send_json_error( [ 'message' => sprintf( __( 'Field "%s" is required.', 'mcafee-booking' ), $field ) ] );
            }
        }

        if ( ! is_email( $data['email'] ) ) {
            wp_send_json_error( [ 'message' => __( 'Please enter a valid email address.', 'mcafee-booking' ) ] );
        }

        global $wpdb;
        $table  = $wpdb->prefix . 'mcafee_bookings';
        $result = $wpdb->insert( $table, $data );

        if ( false === $result ) {
            wp_send_json_error( [ 'message' => __( 'Database error. Please try again.', 'mcafee-booking' ) ] );
        }

        $booking_id = $wpdb->insert_id;

        // Send confirmation email
        self::send_confirmation_email( $booking_id, $data );

        wp_send_json_success( [
            'message'    => __( 'Your mediation session has been scheduled!', 'mcafee-booking' ),
            'booking_id' => $booking_id,
        ] );
    }

    /* ------------------------------------------------------------------ */
    /* Confirmation email (client)                                          */
    /* ------------------------------------------------------------------ */
    private static function send_confirmation_email( int $id, array $data ) {
        $neutral_name = $data['neutral_id'] ? get_the_title( $data['neutral_id'] ) : 'Any Available Neutral';
        $site_name    = get_bloginfo( 'name' ) ?: 'McAfee Mediation';
        $site_url     = home_url();

        // ── Format date nicely ──────────────────────────────────────────
        $date_fmt = '';
        if ( ! empty( $data['booking_date'] ) ) {
            $ts       = strtotime( $data['booking_date'] );
            $date_fmt = $ts ? date_i18n( 'l, F j, Y', $ts ) : $data['booking_date'];
        }

        // ── Subject ─────────────────────────────────────────────────────
        $subject = sprintf(
            __( 'Your Mediation is Confirmed – %s at %s', 'mcafee-booking' ),
            $date_fmt,
            $data['booking_time']
        );

        // ── HTML body ───────────────────────────────────────────────────
        $html = self::build_client_email_html( $id, $data, $neutral_name, $date_fmt, $site_name, $site_url );

        // ── Plain-text fallback ─────────────────────────────────────────
        $plain = self::build_client_email_plain( $id, $data, $neutral_name, $date_fmt );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $site_name . ' <info@mcafeemediation.com>',
        ];

        // Send to client
        wp_mail( $data['email'], $subject, $html, $headers );

        // ── Admin notification ──────────────────────────────────────────
        $admin_subject = sprintf(
            __( '📅 New Booking #%d — %s %s (%s)', 'mcafee-booking' ),
            $id,
            $data['first_name'],
            $data['last_name'],
            $date_fmt
        );
        $admin_html = self::build_admin_email_html( $id, $data, $neutral_name, $date_fmt, $site_name );
        wp_mail( get_option( 'admin_email' ), $admin_subject, $admin_html, $headers );
    }

    /* ------------------------------------------------------------------ */
    /* Client HTML email                                                    */
    /* ------------------------------------------------------------------ */
    private static function build_client_email_html(
        int $id, array $d, string $neutral, string $date_fmt,
        string $site_name, string $site_url
    ) : string {
        $first     = esc_html( $d['first_name'] );
        $case_type = $d['case_type'] ? esc_html( ucwords( str_replace( '_', ' ', $d['case_type'] ) ) ) : '—';
        $case_num  = $d['case_number'] ? esc_html( $d['case_number'] ) : '—';
        $notes     = $d['notes']       ? nl2br( esc_html( $d['notes'] ) ) : '';

        ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Booking Confirmation</title>
<style>
  body{margin:0;padding:0;background:#F0EFed;font-family:Georgia,serif;}
  .wrap{max-width:600px;margin:32px auto;background:#ffffff;border-radius:6px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.10);}
  .header{background:#2B3A5C;padding:36px 40px 28px;}
  .header-logo{font-size:22px;font-weight:bold;color:#ffffff;font-family:Georgia,serif;letter-spacing:.04em;}
  .header-logo span{color:#C5A84B;}
  .header-tagline{font-size:12px;color:rgba(255,255,255,.6);margin-top:4px;font-family:sans-serif;letter-spacing:.08em;text-transform:uppercase;}
  .badge{display:inline-block;background:#C5A84B;color:#fff;font-size:11px;font-family:sans-serif;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:4px 12px;border-radius:20px;margin-bottom:6px;}
  .hero{padding:32px 40px 24px;border-bottom:1px solid #EAEAE6;}
  .hero h1{margin:0 0 8px;font-size:24px;color:#2B3A5C;line-height:1.3;}
  .hero p{margin:0;font-size:15px;color:#555;line-height:1.6;font-family:sans-serif;}
  .details{padding:28px 40px;border-bottom:1px solid #EAEAE6;}
  .details-heading{font-size:11px;font-family:sans-serif;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#888;margin:0 0 16px;}
  .detail-row{display:table;width:100%;margin-bottom:12px;}
  .detail-icon{display:table-cell;width:36px;vertical-align:top;padding-top:2px;}
  .detail-icon svg{display:block;}
  .detail-body{display:table-cell;vertical-align:top;}
  .detail-label{font-size:11px;font-family:sans-serif;color:#888;text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:2px;}
  .detail-value{font-size:15px;color:#1A1A1A;font-weight:600;}
  .divider{height:1px;background:#EAEAE6;margin:0 40px;}
  .case-section{padding:24px 40px;border-bottom:1px solid #EAEAE6;background:#F8F7F5;}
  .case-section table{width:100%;border-collapse:collapse;}
  .case-section td{padding:6px 0;font-family:sans-serif;font-size:13px;color:#555;}
  .case-section td:first-child{color:#888;text-transform:uppercase;font-size:11px;letter-spacing:.06em;width:120px;}
  .notes-section{padding:20px 40px;border-bottom:1px solid #EAEAE6;}
  .notes-section p{font-size:13px;font-family:sans-serif;color:#666;line-height:1.6;margin:0;}
  .cta{padding:28px 40px;text-align:center;}
  .cta p{font-size:13px;font-family:sans-serif;color:#777;line-height:1.6;margin:0 0 20px;}
  .cta-btn{display:inline-block;background:#2B3A5C;color:#ffffff !important;text-decoration:none;padding:12px 32px;border-radius:4px;font-family:sans-serif;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;}
  .footer{background:#2B3A5C;padding:24px 40px;text-align:center;}
  .footer p{margin:0 0 4px;font-size:12px;font-family:sans-serif;color:rgba(255,255,255,.55);}
  .footer a{color:#C5A84B;text-decoration:none;}
  .booking-id{font-size:11px;font-family:sans-serif;color:#aaa;margin-top:12px;}
</style>
</head>
<body>
<div class="wrap">

  <!-- Header -->
  <div class="header">
    <div class="header-logo">McAfee <span>Mediation</span></div>
    <div class="header-tagline">Mediation Revisited</div>
  </div>

  <!-- Hero -->
  <div class="hero">
    <div class="badge">✓ Confirmed</div>
    <h1>Your session is scheduled,<br><?php echo $first; ?>.</h1>
    <p>We look forward to working with you. A member of our team will be in touch with any additional details before your session.</p>
  </div>

  <!-- Session Details -->
  <div class="details">
    <p class="details-heading">Session Details</p>

    <div class="detail-row">
      <div class="detail-icon">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="2" y="3" width="16" height="15" rx="2" stroke="#2B3A5C" stroke-width="1.5"/>
          <path d="M2 8h16" stroke="#2B3A5C" stroke-width="1.5"/>
          <path d="M6 1v4M14 1v4" stroke="#2B3A5C" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <div class="detail-body">
        <span class="detail-label">Date</span>
        <span class="detail-value"><?php echo esc_html( $date_fmt ); ?></span>
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="10" cy="10" r="7.5" stroke="#2B3A5C" stroke-width="1.5"/>
          <path d="M10 6v4l2.5 2.5" stroke="#2B3A5C" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <div class="detail-body">
        <span class="detail-label">Time</span>
        <span class="detail-value"><?php echo esc_html( $d['booking_time'] ); ?></span>
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="10" cy="7" r="3.5" stroke="#2B3A5C" stroke-width="1.5"/>
          <path d="M3 17c0-3.314 3.134-6 7-6s7 2.686 7 6" stroke="#2B3A5C" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <div class="detail-body">
        <span class="detail-label">Neutral Mediator</span>
        <span class="detail-value"><?php echo esc_html( $neutral ); ?></span>
      </div>
    </div>
  </div>

  <!-- Case Info -->
  <div class="case-section">
    <table>
      <tr><td>Case Type</td><td><?php echo $case_type; ?></td></tr>
      <tr><td>Case / File #</td><td><?php echo $case_num; ?></td></tr>
      <tr><td>Booking Ref</td><td>#<?php echo $id; ?></td></tr>
    </table>
  </div>

  <?php if ( $notes ) : ?>
  <!-- Notes -->
  <div class="notes-section">
    <p class="details-heading" style="font-size:11px;font-family:sans-serif;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#888;margin:0 0 8px;">Your Notes</p>
    <p><?php echo $notes; ?></p>
  </div>
  <?php endif; ?>

  <!-- CTA -->
  <div class="cta">
    <p>Need to reschedule or have questions? Contact us directly and reference your booking number <strong>#<?php echo $id; ?></strong>.</p>
    <a href="mailto:info@mcafeemediation.com" class="cta-btn">Contact Us</a>
  </div>

  <!-- Footer -->
  <div class="footer">
    <p><strong style="color:rgba(255,255,255,.8);">McAfee Mediation</strong></p>
    <p>3235 Cains Hill Place, Atlanta, GA 30305</p>
    <p><a href="tel:4044044040">404-404-4040</a> &nbsp;·&nbsp; <a href="mailto:info@mcafeemediation.com">info@mcafeemediation.com</a></p>
    <p class="booking-id">Booking reference #<?php echo $id; ?></p>
  </div>

</div>
</body>
</html>
        <?php
        return ob_get_clean();
    }

    /* ------------------------------------------------------------------ */
    /* Client plain-text fallback                                           */
    /* ------------------------------------------------------------------ */
    private static function build_client_email_plain( int $id, array $d, string $neutral, string $date_fmt ) : string {
        $case_type = $d['case_type'] ? ucwords( str_replace( '_', ' ', $d['case_type'] ) ) : '—';
        return sprintf(
            "Dear %s %s,\n\nYour mediation session is confirmed.\n\n" .
            "────────────────────────\n" .
            "SESSION DETAILS\n" .
            "────────────────────────\n" .
            "Date:        %s\n" .
            "Time:        %s\n" .
            "Neutral:     %s\n" .
            "Case Type:   %s\n" .
            "Case #:      %s\n" .
            "Booking Ref: #%d\n" .
            "────────────────────────\n\n" .
            "Need to reschedule? Contact us at info@mcafeemediation.com or 404-404-4040 and reference booking #%d.\n\n" .
            "McAfee Mediation\n3235 Cains Hill Place, Atlanta, GA 30305\n404-404-4040\ninfo@mcafeemediation.com",
            $d['first_name'], $d['last_name'],
            $date_fmt, $d['booking_time'], $neutral,
            $case_type, ( $d['case_number'] ?: '—' ), $id, $id
        );
    }

    /* ------------------------------------------------------------------ */
    /* Admin notification HTML                                              */
    /* ------------------------------------------------------------------ */
    private static function build_admin_email_html(
        int $id, array $d, string $neutral, string $date_fmt, string $site_name
    ) : string {
        $admin_url = admin_url( 'admin.php?page=mcafee-booking' );
        $case_type = $d['case_type'] ? ucwords( str_replace( '_', ' ', $d['case_type'] ) ) : '—';
        $rows = [
            'Booking #'     => '#' . $id,
            'Date'          => $date_fmt,
            'Time'          => $d['booking_time'],
            'Neutral'       => $neutral,
            'Client Name'   => $d['first_name'] . ' ' . $d['last_name'],
            'Email'         => '<a href="mailto:' . esc_attr( $d['email'] ) . '">' . esc_html( $d['email'] ) . '</a>',
            'Phone'         => $d['phone'] ?: '—',
            'Case Type'     => $case_type,
            'Case / File #' => $d['case_number'] ?: '—',
            'Notes'         => $d['notes'] ? nl2br( esc_html( $d['notes'] ) ) : '—',
        ];

        $rows_html = '';
        foreach ( $rows as $label => $value ) {
            $rows_html .= sprintf(
                '<tr><td style="padding:8px 12px;background:#F8F7F5;font-family:sans-serif;font-size:12px;color:#888;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;border-bottom:1px solid #eee;">%s</td><td style="padding:8px 12px;font-family:sans-serif;font-size:14px;color:#1A1A1A;border-bottom:1px solid #eee;">%s</td></tr>',
                esc_html( $label ), $value
            );
        }

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#F0EFed;font-family:Georgia,serif;">
<div style="max-width:560px;margin:32px auto;background:#fff;border-radius:6px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.10);">
  <div style="background:#2B3A5C;padding:24px 32px;">
    <div style="font-size:13px;font-family:sans-serif;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:.1em;margin-bottom:4px;">New Booking Received</div>
    <div style="font-size:20px;color:#fff;font-weight:bold;">Booking #' . $id . '</div>
  </div>
  <div style="padding:24px 32px 0;">
    <p style="font-family:sans-serif;font-size:14px;color:#555;margin:0 0 20px;">A new mediation session has been booked. Review the details below or <a href="' . esc_url( $admin_url ) . '" style="color:#2B3A5C;font-weight:600;">view in the dashboard</a>.</p>
  </div>
  <table style="width:100%;border-collapse:collapse;margin:0 0 24px;">' . $rows_html . '</table>
  <div style="padding:0 32px 28px;text-align:center;">
    <a href="' . esc_url( $admin_url ) . '" style="display:inline-block;background:#2B3A5C;color:#fff;text-decoration:none;padding:11px 28px;border-radius:4px;font-family:sans-serif;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;">Manage Bookings</a>
  </div>
  <div style="background:#2B3A5C;padding:16px 32px;text-align:center;">
    <p style="margin:0;font-size:11px;font-family:sans-serif;color:rgba(255,255,255,.45);">' . esc_html( $site_name ) . ' · Admin Notification</p>
  </div>
</div></body></html>';
    }
}
