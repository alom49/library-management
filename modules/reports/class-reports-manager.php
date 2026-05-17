<?php
/**
 * Reports Manager — generates PDF and CSV exports.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Reports_Manager {
    private SPST_DB_Reports $db;

    public function __construct() {
        $this->db = new SPST_DB_Reports();
    }

    /**
     * Export issues report as CSV.
     *
     * @param string $from Start date (Y-m-d).
     * @param string $to   End date (Y-m-d).
     */
    public function export_issues_csv( string $from, string $to ): void {
        global $wpdb;
        $items = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.id, b.title AS book_title, b.barcode, u.display_name AS member_name, u.user_email,
                    i.issue_date, i.due_date, i.return_date, i.status, i.fine_amount
             FROM `{$wpdb->prefix}spst_issues` i
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON i.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
             WHERE DATE(i.created_at) BETWEEN %s AND %s
             ORDER BY i.created_at DESC",
            $from, $to
        ) ); // phpcs:ignore

        $filename = 'spst-issues-' . $from . '-to-' . $to . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=' . $filename );

        $fp = fopen( 'php://output', 'w' );
        fputcsv( $fp, array( 'ID', 'Book Title', 'Barcode', 'Member Name', 'Email', 'Issue Date', 'Due Date', 'Return Date', 'Status', 'Fine (₹)' ) );
        foreach ( $items as $row ) {
            fputcsv( $fp, array(
                $row->id, $row->book_title, $row->barcode, $row->member_name, $row->user_email,
                $row->issue_date, $row->due_date, $row->return_date ?? '—', $row->status, $row->fine_amount,
            ) );
        }
        fclose( $fp );
        exit;
    }

    /**
     * Export fines report as CSV.
     *
     * @param string $from Start date.
     * @param string $to   End date.
     */
    public function export_fines_csv( string $from, string $to ): void {
        $data = $this->db->get_fine_collection_report( $from, $to );
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=spst-fines-' . $from . '-to-' . $to . '.csv' );
        $fp = fopen( 'php://output', 'w' );
        fputcsv( $fp, array( 'Date', 'Total Fine Collected (₹)' ) );
        foreach ( $data as $row ) {
            fputcsv( $fp, array( $row->date, $row->total ) );
        }
        fclose( $fp );
        exit;
    }

    /**
     * Export members list as CSV.
     */
    public function export_members_csv(): void {
        $db_members = new SPST_DB_Members();
        $result     = $db_members->get_memberships( array( 'per_page' => 9999 ) );
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=spst-members.csv' );
        $fp = fopen( 'php://output', 'w' );
        fputcsv( $fp, array( 'ID', 'Name', 'Email', 'Card No', 'Plan', 'Start Date', 'Expiry Date', 'Status' ) );
        foreach ( $result['items'] as $m ) {
            fputcsv( $fp, array(
                $m->id, $m->display_name, $m->user_email, $m->member_card_no,
                $m->plan_name, $m->start_date, $m->expiry_date, $m->status,
            ) );
        }
        fclose( $fp );
        exit;
    }

    public function get_popular_books( int $limit = 10 ): array {
        return $this->db->get_popular_books( $limit );
    }

    public function get_activity_log( int $limit = 100, int $user_id = 0 ): array {
        return $this->db->get_activity_log( $limit, $user_id );
    }

    public function get_revenue_summary( string $from = '', string $to = '' ): array {
        return $this->db->get_revenue_summary( $from, $to );
    }
}
