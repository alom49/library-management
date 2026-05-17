<?php
/**
 * Database layer for Fines and Fine Payments.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_DB_Fines
 */
class SPST_DB_Fines {

    private string $fines_table;
    private string $payments_table;

    public function __construct() {
        global $wpdb;
        $this->fines_table    = $wpdb->prefix . 'spst_fines';
        $this->payments_table = $wpdb->prefix . 'spst_fine_payments';
    }

    /**
     * Get fines with optional filters.
     *
     * @param array $args Query args.
     * @return array { items, total }
     */
    public function get_fines( array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'user_id'  => 0,
            'issue_id' => 0,
            'status'   => '',
            'per_page' => 20,
            'offset'   => 0,
        );
        $args   = wp_parse_args( $args, $defaults );
        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['user_id'] ) ) {
            $where[]  = 'f.user_id = %d';
            $params[] = $args['user_id'];
        }

        if ( ! empty( $args['issue_id'] ) ) {
            $where[]  = 'f.issue_id = %d';
            $params[] = $args['issue_id'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'f.status = %s';
            $params[] = $args['status'];
        }

        $where_clause = implode( ' AND ', $where );
        $sql = "
            SELECT f.*, b.title AS book_title, u.display_name AS member_name
            FROM `{$this->fines_table}` f
            LEFT JOIN `{$wpdb->prefix}spst_books` b ON f.book_id = b.id
            LEFT JOIN `{$wpdb->users}` u ON f.user_id = u.ID
            WHERE {$where_clause}
            ORDER BY f.created_at DESC
            LIMIT %d OFFSET %d
        ";
        $params[] = $args['per_page'];
        $params[] = $args['offset'];

        $items = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore

        $count_sql = "SELECT COUNT(*) FROM `{$this->fines_table}` f WHERE {$where_clause}";
        $count_params = array_slice( $params, 0, count( $params ) - 2 );
        $total = empty( $count_params )
            ? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore
            : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $count_params ) ); // phpcs:ignore

        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    /**
     * Get total pending fine for a user.
     *
     * @param int $user_id User ID.
     * @return float
     */
    public function get_user_total_pending_fine( int $user_id ): float {
        global $wpdb;
        return (float) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM `{$this->fines_table}` WHERE user_id = %d AND status = 'pending'",
            $user_id
        ) );
    }

    /**
     * Get or create a fine record for an issue.
     *
     * @param int   $issue_id     Issue ID.
     * @param int   $user_id      User ID.
     * @param int   $book_id      Book ID.
     * @param int   $overdue_days Overdue days.
     * @param float $rate_per_day Fine rate per day.
     * @return int Fine ID.
     */
    public function upsert_fine( int $issue_id, int $user_id, int $book_id, int $overdue_days, float $rate_per_day = 2.0 ): int {
        global $wpdb;

        $amount   = round( $overdue_days * $rate_per_day, 2 );
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM `{$this->fines_table}` WHERE issue_id = %d AND status = 'pending'",
            $issue_id
        ) );

        if ( $existing ) {
            $wpdb->update(
                $this->fines_table,
                array( 'overdue_days' => $overdue_days, 'amount' => $amount, 'updated_at' => current_time( 'mysql' ) ),
                array( 'id' => (int) $existing ),
                array( '%d', '%f', '%s' ),
                array( '%d' )
            ); // phpcs:ignore
            return (int) $existing;
        }

        $wpdb->insert(
            $this->fines_table,
            array(
                'issue_id'     => $issue_id,
                'user_id'      => $user_id,
                'book_id'      => $book_id,
                'overdue_days' => $overdue_days,
                'rate_per_day' => $rate_per_day,
                'amount'       => $amount,
                'status'       => 'pending',
                'created_at'   => current_time( 'mysql' ),
                'updated_at'   => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%d', '%f', '%f', '%s', '%s', '%s' )
        ); // phpcs:ignore
        return (int) $wpdb->insert_id;
    }

    /**
     * Mark a fine as paid.
     *
     * @param int    $fine_id        Fine ID.
     * @param float  $amount_paid    Amount collected.
     * @param string $payment_method Payment method.
     * @param string $transaction_id Optional transaction reference.
     * @return bool
     */
    public function mark_fine_paid( int $fine_id, float $amount_paid, string $payment_method = 'cash', string $transaction_id = '' ): bool {
        global $wpdb;

        $updated = $wpdb->update(
            $this->fines_table,
            array( 'status' => 'paid', 'updated_at' => current_time( 'mysql' ) ),
            array( 'id' => $fine_id ),
            array( '%s', '%s' ),
            array( '%d' )
        ); // phpcs:ignore

        if ( $updated ) {
            $fine = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$this->fines_table}` WHERE id = %d", $fine_id ) );
            $wpdb->insert(
                $this->payments_table,
                array(
                    'fine_id'        => $fine_id,
                    'user_id'        => $fine->user_id ?? 0,
                    'amount_paid'    => $amount_paid,
                    'payment_method' => sanitize_text_field( $payment_method ),
                    'transaction_id' => sanitize_text_field( $transaction_id ),
                    'collected_by'   => get_current_user_id(),
                    'paid_at'        => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%f', '%s', '%s', '%d', '%s' )
            ); // phpcs:ignore
        }

        return (bool) $updated;
    }

    /**
     * Waive a fine.
     *
     * @param int $fine_id Fine ID.
     * @return bool
     */
    public function waive_fine( int $fine_id ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->fines_table,
            array( 'status' => 'waived', 'updated_at' => current_time( 'mysql' ) ),
            array( 'id' => $fine_id ),
            array( '%s', '%s' ),
            array( '%d' )
        ); // phpcs:ignore
    }

    /** Get all fines for a specific user (used by shortcode + student dashboard). */
    public function get_user_fines( int $user_id ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT f.*,
                    b.title AS book_title,
                    GREATEST( 0, f.amount - COALESCE( (
                        SELECT SUM(p.amount_paid) FROM `{$this->payments_table}` p WHERE p.fine_id = f.id
                    ), 0 ) ) AS balance,
                    COALESCE( (
                        SELECT SUM(p.amount_paid) FROM `{$this->payments_table}` p WHERE p.fine_id = f.id
                    ), 0 ) AS paid_amount
             FROM `{$this->fines_table}` f
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON f.book_id = b.id
             WHERE f.user_id = %d
             ORDER BY f.created_at DESC",
            $user_id
        ) ) ?: array(); // phpcs:ignore
    }

    /** Get all pending fines (used by fines-manage.php & accountant dashboard). */
    public function get_pending_fines( int $limit = 500 ): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT f.*,
                    b.title AS book_title,
                    u.display_name AS member_name,
                    u.user_email   AS member_email,
                    i.issue_date, i.due_date,
                    COALESCE( SUM(p.amount_paid), 0 ) AS paid_amount,
                    GREATEST( 0, f.amount - COALESCE( SUM(p.amount_paid), 0 ) ) AS balance
             FROM `{$this->fines_table}` f
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON f.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON f.user_id = u.ID
             LEFT JOIN `{$wpdb->prefix}spst_issues` i ON f.issue_id = i.id
             LEFT JOIN `{$this->payments_table}` p ON p.fine_id = f.id
             WHERE f.status = 'pending'
             GROUP BY f.id
             HAVING balance > 0
             ORDER BY f.created_at DESC
             LIMIT {$limit}"
        ) ?: array(); // phpcs:ignore
    }

    /** Get recent fine payments (used by fines-manage.php & accountant dashboard). */
    public function get_recent_payments( int $limit = 50 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT p.*,
                    u.display_name AS member_name,
                    cu.display_name AS collected_by_name
             FROM `{$this->payments_table}` p
             LEFT JOIN `{$wpdb->users}` u  ON p.user_id = u.ID
             LEFT JOIN `{$wpdb->users}` cu ON p.collected_by = cu.ID
             ORDER BY p.paid_at DESC
             LIMIT %d",
            $limit
        ) ) ?: array(); // phpcs:ignore
    }
}

