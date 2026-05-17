<?php
/**
 * General utility/helper functions for the SPST Library plugin.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Helpers
 */
class SPST_Library_Helpers {

    /**
     * Format a date for display.
     *
     * @param string $date MySQL date string.
     * @param string $format PHP date format.
     * @return string
     */
    public static function format_date( string $date, string $format = 'd M Y' ): string {
        if ( empty( $date ) || '0000-00-00' === $date ) {
            return '—';
        }
        return date_i18n( $format, strtotime( $date ) );
    }

    /**
     * Format currency amount in Indian Rupee.
     *
     * @param float $amount Amount.
     * @return string
     */
    public static function format_currency( float $amount ): string {
        return '₹' . number_format( $amount, 2 );
    }

    /**
     * Calculate overdue days from due date.
     *
     * @param string $due_date Due date (YYYY-MM-DD).
     * @return int Number of days overdue (0 if not overdue).
     */
    public static function calculate_overdue_days( string $due_date ): int {
        $today    = new DateTime( current_time( 'Y-m-d' ) );
        $due      = new DateTime( $due_date );
        $diff     = $today->diff( $due );
        $days     = (int) $diff->days;
        return $today > $due ? $days : 0;
    }

    /**
     * Calculate fine amount based on due_date (and optional return_date).
     * Accepts either:
     *   - Two date strings: calculate_fine( '2024-01-01', '2024-01-10' )
     *   - One date string + null: calculate_fine( '2024-01-01' )  — uses today
     *   - An int overdue_days directly: calculate_fine( 5 )
     *
     * @param string|int $due_date_or_days Due date string OR number of overdue days.
     * @param string|null $return_date     Return date string (or null = today).
     * @param float       $rate_per_day    Override rate (default from settings).
     * @return float
     */
    public static function calculate_fine( $due_date_or_days, $return_date = null, float $rate_per_day = 2.0 ): float {
        $settings     = get_option( 'spst_library_settings', array() );
        $rate         = isset( $settings['fine_per_day'] ) ? (float) $settings['fine_per_day'] : $rate_per_day;

        if ( is_int( $due_date_or_days ) ) {
            // Called with raw overdue days.
            return round( max( 0, $due_date_or_days ) * $rate, 2 );
        }

        // Called with date strings.
        $due    = $due_date_or_days;
        $ret    = $return_date ?: current_time( 'Y-m-d' );

        if ( empty( $due ) || '0000-00-00' === $due ) {
            return 0.0;
        }

        $days = (int) floor( ( strtotime( $ret ) - strtotime( $due ) ) / DAY_IN_SECONDS );
        return round( max( 0, $days ) * $rate, 2 );
    }

    /**
     * Generate a unique barcode for a book.
     *
     * @return string
     */
    public static function generate_book_barcode(): string {
        global $wpdb;
        $prefix  = defined( 'SPST_LIB_BOOK_PREFIX' ) ? SPST_LIB_BOOK_PREFIX : 'SPST-BK-';
        $table   = $wpdb->prefix . 'spst_books';

        do {
            $barcode = $prefix . strtoupper( wp_generate_password( 8, false ) );
            $exists  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$table` WHERE barcode = %s", $barcode ) ); // phpcs:ignore
        } while ( $exists );

        return $barcode;
    }

    /**
     * Generate a unique library card number for a member.
     *
     * @param string $prefix Card prefix.
     * @return string
     */
    public static function generate_card_number( string $prefix = '' ): string {
        if ( empty( $prefix ) ) {
            $settings = get_option( 'spst_library_settings', array() );
            $prefix   = $settings['student_card_prefix'] ?? SPST_LIB_STUDENT_PREFIX;
        }
        return $prefix . date( 'Ymd' ) . wp_rand( 1000, 9999 );
    }

    /**
     * Get the label for a book status.
     *
     * @param string $status Status slug.
     * @return string
     */
    public static function book_status_label( string $status ): string {
        $labels = array(
            'active'     => '<span class="spst-badge spst-badge-success">Active</span>',
            'lost'       => '<span class="spst-badge spst-badge-danger">Lost</span>',
            'damaged'    => '<span class="spst-badge spst-badge-warning">Damaged</span>',
            'withdrawn'  => '<span class="spst-badge spst-badge-secondary">Withdrawn</span>',
        );
        return $labels[ $status ] ?? '<span class="spst-badge spst-badge-secondary">' . esc_html( $status ) . '</span>';
    }

    /**
     * Get the label for an issue status.
     *
     * @param string $status Status slug.
     * @return string
     */
    public static function issue_status_label( string $status ): string {
        $labels = array(
            'issued'   => '<span class="spst-badge spst-badge-info">Issued</span>',
            'returned' => '<span class="spst-badge spst-badge-success">Returned</span>',
            'overdue'  => '<span class="spst-badge spst-badge-danger">Overdue</span>',
            'lost'     => '<span class="spst-badge spst-badge-danger">Lost</span>',
            'renewed'  => '<span class="spst-badge spst-badge-warning">Renewed</span>',
        );
        return $labels[ $status ] ?? '<span class="spst-badge spst-badge-secondary">' . esc_html( $status ) . '</span>';
    }

    /**
     * Get the label for a membership status.
     *
     * @param string $status Status slug.
     * @return string
     */
    public static function membership_status_label( string $status ): string {
        $labels = array(
            'active'    => '<span class="spst-badge spst-badge-success">Active</span>',
            'expired'   => '<span class="spst-badge spst-badge-danger">Expired</span>',
            'suspended' => '<span class="spst-badge spst-badge-warning">Suspended</span>',
            'pending'   => '<span class="spst-badge spst-badge-secondary">Pending</span>',
        );
        return $labels[ $status ] ?? '<span class="spst-badge spst-badge-secondary">' . esc_html( $status ) . '</span>';
    }

    /**
     * Get summary statistics for the dashboard.
     *
     * @return array
     */
    public static function get_dashboard_stats(): array {
        $cached = get_transient( 'spst_library_stats_cache' );
        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;

        $stats = array(
            'total_books'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_books` WHERE status = 'active'" ),
            'issued_books'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_issues` WHERE status = 'issued'" ),
            'overdue_books'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_issues` WHERE status = 'overdue'" ),
            'total_members'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_memberships` WHERE status = 'active'" ),
            'pending_fines'      => (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount),0) FROM `{$wpdb->prefix}spst_fines` WHERE status = 'pending'" ),
            'digital_resources'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_digital_resources`" ),
            'pending_renewals'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_renewals` WHERE status = 'pending'" ),
            'today_issued'       => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_issues` WHERE DATE(created_at) = %s", current_time( 'Y-m-d' ) ) ),
            'today_returns'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_returns` WHERE DATE(created_at) = %s", current_time( 'Y-m-d' ) ) ),
            'total_payments'     => (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount),0) FROM `{$wpdb->prefix}spst_payments` WHERE status = 'success'" ),
        );

        set_transient( 'spst_library_stats_cache', $stats, 5 * MINUTE_IN_SECONDS );
        return $stats;
    }

    /**
     * Get the plugin setting value.
     *
     * @param string $key Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     */
    public static function get_setting( string $key, $default = '' ) {
        $settings = get_option( 'spst_library_settings', array() );
        return $settings[ $key ] ?? $default;
    }

    /**
     * Send a JSON success response.
     *
     * @param mixed  $data    Response data.
     * @param string $message Success message.
     */
    public static function json_success( $data = null, string $message = 'Success' ): void {
        wp_send_json_success( array( 'message' => $message, 'data' => $data ) );
    }

    /**
     * Send a JSON error response.
     *
     * @param string $message Error message.
     * @param int    $code    HTTP status code.
     */
    public static function json_error( string $message = 'Error', int $code = 400 ): void {
        wp_send_json_error( array( 'message' => $message ), $code );
    }

    /**
     * Paginate a query result.
     *
     * @param int $total Total items.
     * @param int $per_page Items per page.
     * @return array Pagination data.
     */
    public static function paginate( int $total, int $per_page = 20 ): array {
        $current_page = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
        $total_pages  = ceil( $total / $per_page );
        $offset       = ( $current_page - 1 ) * $per_page;

        return compact( 'current_page', 'total_pages', 'offset', 'per_page', 'total' );
    }
}
