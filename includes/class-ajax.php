<?php
/**
 * Central AJAX dispatcher — routes all wp_ajax_spst_* calls to module handlers.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Ajax
 */
class SPST_Library_Ajax {

    public function __construct() {
        $this->register_actions();
    }

    /**
     * Register all AJAX actions.
     */
    private function register_actions(): void {
        $actions = array(
            // Books.
            'spst_search_books'    => 'search_books',
            'spst_get_book'        => 'get_book',
            'spst_add_book'        => 'add_book',
            'spst_edit_book'       => 'edit_book',
            'spst_delete_book'     => 'delete_book',
            'spst_get_barcode_book' => 'get_barcode_book',

            // Issues.
            'spst_issue_book'      => 'issue_book',
            'spst_return_book'     => 'return_book',
            'spst_renew_book'      => 'renew_book',
            'spst_approve_renewal' => 'approve_renewal',
            'spst_get_user_issues' => 'get_user_issues',

            // Members.
            'spst_search_users'    => 'search_users',

            // Fines.
            'spst_collect_fine'    => 'collect_fine',
            'spst_waive_fine'      => 'waive_fine',

            // Analytics.
            'spst_get_chart_data'  => 'get_chart_data',
            'spst_get_stats'       => 'get_stats',

            // Bookings.
            'spst_book_room'       => 'book_room',
            'spst_confirm_booking' => 'confirm_booking',
            'spst_cancel_booking'  => 'cancel_booking',

            // Reports.
            'spst_export_report'   => 'export_report',

            // Settings.
            'spst_save_settings'   => 'save_settings',

            // Notifications.
            'spst_get_notifications' => 'get_notifications',

            // Digital Library.
            'spst_add_digital_resource' => 'add_digital_resource',
            'spst_delete_digital_resource' => 'delete_digital_resource',

            // Master Data.
            'spst_save_category'   => 'save_category',
            'spst_delete_category' => 'delete_category',
            'spst_save_shelf'      => 'save_shelf',
            'spst_delete_shelf'    => 'delete_shelf',
            'spst_save_plan'       => 'save_plan',
            'spst_delete_plan'     => 'delete_plan',
        );

        foreach ( $actions as $action => $method ) {
            add_action( 'wp_ajax_' . $action, array( $this, $method ) );
        }

        // Non-authenticated actions (guests can search catalog).
        add_action( 'wp_ajax_nopriv_spst_search_books', array( $this, 'search_books' ) );

        // Frontend shortcode actions (logged-in users on public pages).
        add_action( 'wp_ajax_spst_apply_membership', array( $this, 'apply_membership' ) );
        add_action( 'wp_ajax_nopriv_spst_book_room',  array( $this, 'book_room_frontend' ) );
        add_action( 'wp_ajax_spst_book_room_frontend', array( $this, 'book_room_frontend' ) );
        // Export CSV (GET request with nonce).
        add_action( 'wp_ajax_spst_export_csv', array( $this, 'export_csv' ) );
    }

    // ─── Book Actions ────────────────────────────────────────────────────────

    public function search_books(): void {
        $query    = SPST_Library_Security::sanitize_input( 'query' );
        $category = SPST_Library_Security::sanitize_int( 'category_id' );
        $status   = SPST_Library_Security::sanitize_input( 'status' );
        $manager  = new SPST_Books_Manager();
        $result   = $manager->search( $query, array_filter( array(
            'category_id' => $category,
            'status'      => $status,
        ) ) );
        wp_send_json_success( $result );
    }

    public function get_book(): void {
        $book_id = SPST_Library_Security::sanitize_int( 'book_id' );
        $manager = new SPST_Books_Manager();
        $book    = $manager->get_book( $book_id );
        if ( $book ) {
            wp_send_json_success( $book );
        } else {
            wp_send_json_error( array( 'message' => __( 'Book not found.', 'spst-library' ) ) );
        }
    }

    public function get_barcode_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_barcode_nonce' );
        $barcode = SPST_Library_Security::sanitize_input( 'barcode' );
        $manager = new SPST_Books_Manager();
        $book    = $manager->get_by_barcode( $barcode );
        $book ? wp_send_json_success( $book ) : wp_send_json_error( array( 'message' => __( 'No book found with this barcode.', 'spst-library' ) ) );
    }

    public function add_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_book_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );

        $manager = new SPST_Books_Manager();
        $result  = $manager->add_book( array(
            'title'          => SPST_Library_Security::sanitize_input( 'title' ),
            'isbn'           => SPST_Library_Security::sanitize_input( 'isbn' ),
            'author_name'    => SPST_Library_Security::sanitize_input( 'author_name' ),
            'author_id'      => SPST_Library_Security::sanitize_int( 'author_id' ),
            'publisher'      => SPST_Library_Security::sanitize_input( 'publisher' ),
            'edition'        => SPST_Library_Security::sanitize_input( 'edition' ),
            'year'           => SPST_Library_Security::sanitize_int( 'year' ),
            'category_id'    => SPST_Library_Security::sanitize_int( 'category_id' ),
            'department'     => SPST_Library_Security::sanitize_input( 'department' ),
            'shelf_id'       => SPST_Library_Security::sanitize_int( 'shelf_id' ),
            'total_copies'   => SPST_Library_Security::sanitize_int( 'total_copies' ) ?: 1,
            'price'          => SPST_Library_Security::sanitize_decimal( 'price' ),
            'language'       => SPST_Library_Security::sanitize_input( 'language' ),
            'pages'          => SPST_Library_Security::sanitize_int( 'pages' ),
            'description'    => SPST_Library_Security::sanitize_textarea( 'description' ),
            'tags'           => SPST_Library_Security::sanitize_input( 'tags' ),
        ) );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function edit_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_book_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );

        $book_id = SPST_Library_Security::sanitize_int( 'book_id' );
        $manager = new SPST_Books_Manager();
        $result  = $manager->update_book( $book_id, array(
            'title'        => SPST_Library_Security::sanitize_input( 'title' ),
            'isbn'         => SPST_Library_Security::sanitize_input( 'isbn' ),
            'publisher'    => SPST_Library_Security::sanitize_input( 'publisher' ),
            'edition'      => SPST_Library_Security::sanitize_input( 'edition' ),
            'year'         => SPST_Library_Security::sanitize_int( 'year' ),
            'category_id'  => SPST_Library_Security::sanitize_int( 'category_id' ),
            'department'   => SPST_Library_Security::sanitize_input( 'department' ),
            'shelf_id'     => SPST_Library_Security::sanitize_int( 'shelf_id' ),
            'total_copies' => SPST_Library_Security::sanitize_int( 'total_copies' ),
            'price'        => SPST_Library_Security::sanitize_decimal( 'price' ),
            'language'     => SPST_Library_Security::sanitize_input( 'language' ),
            'description'  => SPST_Library_Security::sanitize_textarea( 'description' ),
            'status'       => SPST_Library_Security::sanitize_input( 'status' ),
            'tags'         => SPST_Library_Security::sanitize_input( 'tags' ),
        ) );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function delete_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_book_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );
        $book_id = SPST_Library_Security::sanitize_int( 'book_id' );
        $manager = new SPST_Books_Manager();
        $result  = $manager->delete_book( $book_id );
        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    // ─── Issue Actions ───────────────────────────────────────────────────────

    public function issue_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_issue_nonce' );
        SPST_Library_Security::require_capability( 'spst_issue_books' );

        $manager = spst_library()->issues;
        $result  = $manager->issue_book(
            SPST_Library_Security::sanitize_int( 'book_id' ),
            SPST_Library_Security::sanitize_int( 'user_id' ),
            SPST_Library_Security::sanitize_input( 'due_date' ),
            SPST_Library_Security::sanitize_textarea( 'remarks' )
        );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function return_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_return_nonce' );
        SPST_Library_Security::require_capability( 'spst_return_books' );

        $manager      = spst_library()->issues;
        $collect_fine = (bool) SPST_Library_Security::sanitize_int( 'collect_fine' );
        $result       = $manager->return_book(
            SPST_Library_Security::sanitize_int( 'issue_id' ),
            SPST_Library_Security::sanitize_input( 'condition' ) ?: 'good',
            $collect_fine,
            SPST_Library_Security::sanitize_input( 'payment_method' ) ?: 'cash'
        );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function renew_book(): void {
        SPST_Library_Security::verify_nonce( 'spst_issue_nonce' );
        $issue_id = SPST_Library_Security::sanitize_int( 'issue_id' );
        $db       = new SPST_DB_Issues();
        $renewal_id = $db->insert_renewal_request( $issue_id, get_current_user_id() );
        if ( $renewal_id ) {
            wp_send_json_success( array( 'message' => __( 'Renewal request submitted successfully.', 'spst-library' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to submit renewal request.', 'spst-library' ) ) );
        }
    }

    public function approve_renewal(): void {
        SPST_Library_Security::verify_nonce( 'spst_issue_nonce' );
        SPST_Library_Security::require_capability( 'spst_issue_books' );
        $result = spst_library()->issues->approve_renewal(
            SPST_Library_Security::sanitize_int( 'renewal_id' ),
            SPST_Library_Security::sanitize_int( 'extra_days' ) ?: 14
        );
        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function get_user_issues(): void {
        SPST_Library_Security::verify_nonce( 'spst_issue_nonce' );
        $user_id = SPST_Library_Security::sanitize_int( 'user_id' ) ?: get_current_user_id();
        $db      = new SPST_DB_Issues();
        $result  = $db->get_issues( array( 'user_id' => $user_id ) );
        wp_send_json_success( $result );
    }

    // ─── Members / Users ────────────────────────────────────────────────────

    public function search_users(): void {
        SPST_Library_Security::verify_nonce( 'spst_users_nonce' );
        $query = SPST_Library_Security::sanitize_input( 'query' );
        $users = get_users( array(
            'search'         => '*' . $query . '*',
            'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
            'number'         => 20,
        ) );
        $data = array_map( function( $u ) {
            return array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email );
        }, $users );
        wp_send_json_success( $data );
    }

    // ─── Fines ──────────────────────────────────────────────────────────────

    public function collect_fine(): void {
        SPST_Library_Security::verify_nonce( 'spst_fine_nonce' );
        SPST_Library_Security::require_capability( 'spst_collect_fines' );
        $db     = new SPST_DB_Fines();
        $result = $db->mark_fine_paid(
            SPST_Library_Security::sanitize_int( 'fine_id' ),
            SPST_Library_Security::sanitize_decimal( 'amount' ),
            SPST_Library_Security::sanitize_input( 'payment_method' ) ?: 'cash',
            SPST_Library_Security::sanitize_input( 'transaction_id' )
        );
        $result ? wp_send_json_success( array( 'message' => __( 'Fine collected.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed to collect fine.', 'spst-library' ) ) );
    }

    public function waive_fine(): void {
        SPST_Library_Security::verify_nonce( 'spst_fine_nonce' );
        SPST_Library_Security::require_capability( 'manage_options' );
        $db     = new SPST_DB_Fines();
        $result = $db->waive_fine( SPST_Library_Security::sanitize_int( 'fine_id' ) );
        $result ? wp_send_json_success( array( 'message' => __( 'Fine waived.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    // ─── Analytics ──────────────────────────────────────────────────────────

    public function get_chart_data(): void {
        SPST_Library_Security::verify_nonce( 'spst_analytics_nonce' );
        $chart_type = SPST_Library_Security::sanitize_input( 'chart_type' );
        $analytics  = new SPST_Analytics();
        $data       = array();

        switch ( $chart_type ) {
            case 'issue_trend':
                $data = $analytics->get_issue_chart_data();
                break;
            case 'categories':
                $data = $analytics->get_category_chart_data();
                break;
            case 'membership_growth':
                $data = $analytics->get_membership_growth_data();
                break;
            case 'popular_books':
                $data = $analytics->get_popular_books();
                break;
            case 'department_usage':
                $data = $analytics->get_department_usage();
                break;
        }

        wp_send_json_success( $data );
    }

    public function get_stats(): void {
        SPST_Library_Security::verify_nonce( 'spst_analytics_nonce' );
        wp_send_json_success( SPST_Library_Helpers::get_dashboard_stats() );
    }

    // ─── Bookings ────────────────────────────────────────────────────────────

    public function book_room(): void {
        SPST_Library_Security::verify_nonce( 'spst_booking_nonce' );
        $manager = new SPST_Booking_Manager();
        $result  = $manager->book_slot( array(
            'room_id'      => SPST_Library_Security::sanitize_int( 'room_id' ),
            'booking_date' => SPST_Library_Security::sanitize_input( 'booking_date' ),
            'start_time'   => SPST_Library_Security::sanitize_input( 'start_time' ),
            'end_time'     => SPST_Library_Security::sanitize_input( 'end_time' ),
            'purpose'      => SPST_Library_Security::sanitize_input( 'purpose' ),
        ) );
        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function confirm_booking(): void {
        SPST_Library_Security::verify_nonce( 'spst_booking_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_bookings' );
        $manager = new SPST_Booking_Manager();
        $result  = $manager->confirm_booking( SPST_Library_Security::sanitize_int( 'booking_id' ) );
        $result ? wp_send_json_success( array( 'message' => __( 'Booking confirmed.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    public function cancel_booking(): void {
        SPST_Library_Security::verify_nonce( 'spst_booking_nonce' );
        $manager = new SPST_Booking_Manager();
        $result  = $manager->cancel_booking( SPST_Library_Security::sanitize_int( 'booking_id' ) );
        $result ? wp_send_json_success( array( 'message' => __( 'Booking cancelled.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    // ─── Reports ─────────────────────────────────────────────────────────────

    public function export_report(): void {
        SPST_Library_Security::verify_get_nonce( 'spst_report_export' );
        SPST_Library_Security::require_capability_page( 'spst_view_reports' );

        $type = SPST_Library_Security::sanitize_input( 'type', 'get' );
        $from = SPST_Library_Security::sanitize_input( 'from', 'get' );
        $to   = SPST_Library_Security::sanitize_input( 'to', 'get' );

        $manager = new SPST_Reports_Manager();
        switch ( $type ) {
            case 'issues':
                $manager->export_issues_csv( $from ?: date( 'Y-m-01' ), $to ?: current_time( 'Y-m-d' ) );
                break;
            case 'fines':
                $manager->export_fines_csv( $from ?: date( 'Y-m-01' ), $to ?: current_time( 'Y-m-d' ) );
                break;
            case 'members':
                $manager->export_members_csv();
                break;
            default:
                wp_die( esc_html__( 'Unknown report type.', 'spst-library' ) );
        }
    }

    // ─── Settings ────────────────────────────────────────────────────────────

    public function save_settings(): void {
        SPST_Library_Security::verify_nonce( 'spst_settings_nonce' );
        SPST_Library_Security::require_capability( 'manage_options' );

        $fields = array(
            'library_name', 'library_email', 'book_prefix', 'student_card_prefix',
            'fine_per_day', 'student_issue_days', 'faculty_issue_days', 'max_renewals',
            'reservation_days', 'email_notifications', 'sms_notifications', 'whatsapp_notifications',
            'razorpay_enabled', 'razorpay_key_id', 'razorpay_key_secret', 'dark_mode_default',
            'block_issue_on_fine',
        );

        $current  = get_option( 'spst_library_settings', array() );
        foreach ( $fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                $current[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
            }
        }

        update_option( 'spst_library_settings', $current );
        delete_transient( 'spst_library_stats_cache' );
        wp_send_json_success( array( 'message' => __( 'Settings saved successfully.', 'spst-library' ) ) );
    }

    // ─── Notifications ────────────────────────────────────────────────────────

    public function get_notifications(): void {
        SPST_Library_Security::verify_nonce( 'spst_notif_nonce' );
        $db   = new SPST_DB_Notifications();
        $data = $db->get_user_notifications( get_current_user_id() );
        wp_send_json_success( $data );
    }

    // ─── Digital Library ──────────────────────────────────────────────────────

    public function add_digital_resource(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_digital' );

        $manager = new SPST_Digital_Manager();
        $result  = $manager->add_resource( array(
            'title'        => SPST_Library_Security::sanitize_input( 'title' ),
            'type'         => SPST_Library_Security::sanitize_input( 'type' ),
            'access_level' => SPST_Library_Security::sanitize_input( 'access_level' ),
            'file_path'    => SPST_Library_Security::sanitize_input( 'file_path' ),
            'description'  => SPST_Library_Security::sanitize_textarea( 'description' ),
        ) );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    public function delete_digital_resource(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_digital' );

        $id = SPST_Library_Security::sanitize_int( 'id' );
        $manager = new SPST_Digital_Manager();
        $result = $manager->delete_resource( $id );

        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    // ─── Master Data ──────────────────────────────────────────────────────────

    public function save_category(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' ); // Librarian/Admin

        $id   = SPST_Library_Security::sanitize_int( 'id' );
        $name = SPST_Library_Security::sanitize_input( 'name' );
        $db   = new SPST_DB_Books();

        if ( $id ) {
            $result = $db->update_category( $id, $name );
        } else {
            $result = (bool) $db->insert_category( $name );
        }

        $result ? wp_send_json_success( array( 'message' => __( 'Category saved successfully.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed to save category.', 'spst-library' ) ) );
    }

    public function delete_category(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );

        $id = SPST_Library_Security::sanitize_int( 'id' );
        $db = new SPST_DB_Books();
        $db->delete_category( $id ) ? wp_send_json_success( array( 'message' => __( 'Category deleted.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    public function save_shelf(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );

        $id   = SPST_Library_Security::sanitize_int( 'id' );
        $data = array(
            'rack_no'  => SPST_Library_Security::sanitize_input( 'rack_no' ),
            'shelf_no' => SPST_Library_Security::sanitize_input( 'shelf_no' ),
            'location' => SPST_Library_Security::sanitize_input( 'location' ),
            'capacity' => SPST_Library_Security::sanitize_int( 'capacity' ),
        );
        $db = new SPST_DB_Books();

        if ( $id ) {
            $result = $db->update_shelf( $id, $data );
        } else {
            $result = (bool) $db->insert_shelf( $data );
        }

        $result ? wp_send_json_success( array( 'message' => __( 'Shelf saved successfully.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed to save shelf.', 'spst-library' ) ) );
    }

    public function delete_shelf(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'spst_manage_books' );

        $id = SPST_Library_Security::sanitize_int( 'id' );
        $db = new SPST_DB_Books();
        $db->delete_shelf( $id ) ? wp_send_json_success( array( 'message' => __( 'Shelf deleted.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    public function save_plan(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'manage_options' ); // Admin only

        $id   = SPST_Library_Security::sanitize_int( 'id' );
        $data = array(
            'name'          => SPST_Library_Security::sanitize_input( 'name' ),
            'duration_days' => SPST_Library_Security::sanitize_int( 'duration_days' ),
            'max_books'     => SPST_Library_Security::sanitize_int( 'max_books' ),
            'price'         => SPST_Library_Security::sanitize_decimal( 'price' ),
            'is_active'     => SPST_Library_Security::sanitize_int( 'is_active' ),
        );
        $db = new SPST_DB_Members();

        if ( $id ) {
            $result = $db->update_plan( $id, $data );
        } else {
            $result = (bool) $db->insert_plan( $data );
        }

        $result ? wp_send_json_success( array( 'message' => __( 'Plan saved successfully.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed to save plan.', 'spst-library' ) ) );
    }

    public function delete_plan(): void {
        check_ajax_referer( 'spst_ajax_nonce', 'spst_nonce' );
        SPST_Library_Security::require_capability( 'manage_options' ); // Admin only

        $id = SPST_Library_Security::sanitize_int( 'id' );
        $db = new SPST_DB_Members();
        $db->delete_plan( $id ) ? wp_send_json_success( array( 'message' => __( 'Plan deleted.', 'spst-library' ) ) ) : wp_send_json_error( array( 'message' => __( 'Failed.', 'spst-library' ) ) );
    }

    // ─── Shortcode: Frontend Room Booking ─────────────────────────────────────

    public function book_room_frontend(): void {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in to book a room.', 'spst-library' ) ) );
        }
        check_ajax_referer( 'spst_ajax_nonce', 'nonce' );
        $manager = new SPST_Booking_Manager();
        $result  = $manager->book_slot( array(
            'room_id'      => absint( $_POST['room_id'] ?? 0 ),
            'booking_date' => sanitize_text_field( wp_unslash( $_POST['booking_date'] ?? '' ) ),
            'start_time'   => sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) ),
            'end_time'     => sanitize_text_field( wp_unslash( $_POST['end_time'] ?? '' ) ),
            'purpose'      => sanitize_text_field( wp_unslash( $_POST['purpose'] ?? '' ) ),
            'user_id'      => get_current_user_id(),
        ) );
        $result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
    }

    // ─── Shortcode: Apply for Membership ─────────────────────────────────────

    public function apply_membership(): void {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'spst-library' ) ) );
        }
        check_ajax_referer( 'spst_ajax_nonce', 'nonce' );
        $plan_id = absint( $_POST['plan_id'] ?? 0 );
        if ( ! $plan_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid plan.', 'spst-library' ) ) );
        }
        $db         = new SPST_DB_Members();
        $existing   = $db->get_user_membership( get_current_user_id() );
        if ( $existing && $existing->status === 'active' ) {
            wp_send_json_error( array( 'message' => __( 'You already have an active membership.', 'spst-library' ) ) );
        }
        $plan = $db->get_plan( $plan_id );
        if ( ! $plan ) {
            wp_send_json_error( array( 'message' => __( 'Plan not found.', 'spst-library' ) ) );
        }
        $membership_id = $db->insert_membership( array(
            'user_id'        => get_current_user_id(),
            'plan_id'        => $plan_id,
            'start_date'     => current_time( 'Y-m-d' ),
            'expiry_date'    => date( 'Y-m-d', strtotime( '+' . (int) $plan->duration_days . ' days' ) ),
            'status'         => 'pending',
            'payment_status' => 'pending',
        ) );
        if ( $membership_id ) {
            SPST_Library_Security::log_activity( 'membership_apply', 'Applied for plan: ' . $plan->name );
            wp_send_json_success( array( 'message' => __( 'Application submitted! The library will confirm your membership shortly.', 'spst-library' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to submit application. Please try again.', 'spst-library' ) ) );
        }
    }

    // ─── Export CSV (GET request from Reports page) ───────────────────────────

    public function export_csv(): void {
        $nonce  = sanitize_text_field( wp_unslash( $_GET['nonce'] ?? '' ) );
        if ( ! wp_verify_nonce( $nonce, 'spst_ajax_nonce' ) ) { wp_die( 'Security check failed.' ); }
        if ( ! current_user_can( 'spst_view_reports' ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied.' ); }
        $report  = sanitize_key( $_GET['report'] ?? '' );
        $from    = sanitize_text_field( $_GET['from'] ?? gmdate('Y-m-01') );
        $to      = sanitize_text_field( $_GET['to'] ?? gmdate('Y-m-t') );
        $manager = new SPST_Reports_Manager();
        switch ( $report ) {
            case 'issues':  $manager->export_issues_csv( $from, $to );  break;
            case 'fines':   $manager->export_fines_csv( $from, $to );   break;
            case 'members': $manager->export_members_csv(); break;
            default:        wp_die( 'Unknown report type.' );
        }
    }
}
