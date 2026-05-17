<?php
/**
 * Database layer for Book Issues, Returns, and Renewals.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_DB_Issues
 */
class SPST_DB_Issues {

    private string $issues_table;
    private string $returns_table;
    private string $renewals_table;
    private string $books_table;
    private string $fines_table;

    public function __construct() {
        global $wpdb;
        $this->issues_table   = $wpdb->prefix . 'spst_issues';
        $this->returns_table  = $wpdb->prefix . 'spst_returns';
        $this->renewals_table = $wpdb->prefix . 'spst_renewals';
        $this->books_table    = $wpdb->prefix . 'spst_books';
        $this->fines_table    = $wpdb->prefix . 'spst_fines';
    }

    /**
     * Get issues with filters.
     *
     * @param array $args Query arguments.
     * @return array { items: array, total: int }
     */
    public function get_issues( array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'user_id'  => 0,
            'book_id'  => 0,
            'status'   => '',
            'search'   => '',
            'per_page' => 20,
            'offset'   => 0,
            'orderby'  => 'i.created_at',
            'order'    => 'DESC',
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['user_id'] ) ) {
            $where[]  = 'i.user_id = %d';
            $params[] = $args['user_id'];
        }

        if ( ! empty( $args['book_id'] ) ) {
            $where[]  = 'i.book_id = %d';
            $params[] = $args['book_id'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'i.status = %s';
            $params[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(b.title LIKE %s OR u.display_name LIKE %s OR b.barcode LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_clause = implode( ' AND ', $where );
        $order        = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

        $sql = "
            SELECT i.*, b.title AS book_title, b.barcode, b.cover_image,
                   u.display_name AS member_name, u.user_email AS member_email,
                   ib.display_name AS issued_by_name,
                   f.amount AS fine_amount, f.status AS fine_status
            FROM `{$this->issues_table}` i
            LEFT JOIN `{$this->books_table}` b ON i.book_id = b.id
            LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
            LEFT JOIN `{$wpdb->users}` ib ON i.issued_by = ib.ID
            LEFT JOIN `{$this->fines_table}` f ON f.issue_id = i.id
            WHERE {$where_clause}
            ORDER BY {$args['orderby']} {$order}
            LIMIT %d OFFSET %d
        ";

        $params[] = $args['per_page'];
        $params[] = $args['offset'];

        $items = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore

        $count_sql = "
            SELECT COUNT(*)
            FROM `{$this->issues_table}` i
            LEFT JOIN `{$this->books_table}` b ON i.book_id = b.id
            LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
            WHERE {$where_clause}
        ";
        $count_params = array_slice( $params, 0, count( $params ) - 2 );
        $total        = empty( $count_params )
            ? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore
            : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $count_params ) ); // phpcs:ignore

        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    /**
     * Get a single issue record.
     *
     * @param int $issue_id Issue ID.
     * @return object|null
     */
    public function get_issue( int $issue_id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT i.*, b.title AS book_title, b.barcode, b.cover_image,
                    u.display_name AS member_name, u.user_email AS member_email
             FROM `{$this->issues_table}` i
             LEFT JOIN `{$this->books_table}` b ON i.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
             WHERE i.id = %d",
            $issue_id
        ) );
    }

    /**
     * Check if a user currently has a specific book issued.
     *
     * @param int $user_id User ID.
     * @param int $book_id Book ID.
     * @return object|null
     */
    public function get_active_issue( int $user_id, int $book_id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$this->issues_table}` WHERE user_id = %d AND book_id = %d AND status IN ('issued','overdue','renewed')",
            $user_id,
            $book_id
        ) );
    }

    /**
     * Count books currently issued to a user.
     *
     * @param int $user_id User ID.
     * @return int
     */
    public function count_user_active_issues( int $user_id ): int {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$this->issues_table}` WHERE user_id = %d AND status IN ('issued','overdue','renewed')",
            $user_id
        ) );
    }

    /**
     * Insert a new issue record.
     *
     * @param array $data Issue data.
     * @return int|false Issue ID or false.
     */
    public function insert_issue( array $data ) {
        global $wpdb;
        $result = $wpdb->insert(
            $this->issues_table,
            array(
                'book_id'    => absint( $data['book_id'] ),
                'user_id'    => absint( $data['user_id'] ),
                'issued_by'  => absint( $data['issued_by'] ?? get_current_user_id() ),
                'issue_date' => sanitize_text_field( $data['issue_date'] ),
                'due_date'   => sanitize_text_field( $data['due_date'] ),
                'status'     => 'issued',
                'remarks'    => sanitize_textarea_field( $data['remarks'] ?? '' ),
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Mark an issue as returned.
     *
     * @param int    $issue_id   Issue ID.
     * @param string $return_date Return date (Y-m-d).
     * @param string $condition   Book condition ('good','damaged','lost').
     * @return bool
     */
    public function mark_returned( int $issue_id, string $return_date, string $condition = 'good' ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->issues_table,
            array(
                'status'      => 'returned',
                'return_date' => sanitize_text_field( $return_date ),
                'updated_at'  => current_time( 'mysql' ),
            ),
            array( 'id' => $issue_id ),
            array( '%s', '%s', '%s' ),
            array( '%d' )
        ); // phpcs:ignore
    }

    /**
     * Insert a return record.
     *
     * @param array $data Return data.
     * @return int|false
     */
    public function insert_return( array $data ) {
        global $wpdb;
        $result = $wpdb->insert(
            $this->returns_table,
            array(
                'issue_id'       => absint( $data['issue_id'] ),
                'book_id'        => absint( $data['book_id'] ),
                'user_id'        => absint( $data['user_id'] ),
                'returned_by'    => absint( $data['returned_by'] ?? get_current_user_id() ),
                'return_date'    => sanitize_text_field( $data['return_date'] ),
                'condition'      => in_array( $data['condition'] ?? 'good', array( 'good', 'damaged', 'lost' ), true ) ? $data['condition'] : 'good',
                'fine_collected' => (float) ( $data['fine_collected'] ?? 0 ),
                'remarks'        => sanitize_textarea_field( $data['remarks'] ?? '' ),
                'created_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%d', '%s', '%s', '%f', '%s', '%s' )
        ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Update overdue status for all issues past their due date.
     */
    public function mark_overdue(): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->issues_table}` SET status = 'overdue', updated_at = %s
             WHERE status = 'issued' AND due_date < %s",
            current_time( 'mysql' ),
            current_time( 'Y-m-d' )
        ) ); // phpcs:ignore
    }

    /**
     * Get all overdue issues.
     *
     * @return array
     */
    public function get_overdue_issues(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT i.*, b.title AS book_title, u.display_name AS member_name, u.user_email AS member_email
             FROM `{$this->issues_table}` i
             LEFT JOIN `{$this->books_table}` b ON i.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
             WHERE i.status IN ('overdue','issued') AND i.due_date < CURDATE()"
        ) ?: array(); // phpcs:ignore
    }

    /**
     * Get pending renewal requests.
     *
     * @return array
     */
    public function get_pending_renewals(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT r.*, i.book_id, i.due_date AS current_due, b.title AS book_title, u.display_name AS member_name
             FROM `{$this->renewals_table}` r
             LEFT JOIN `{$this->issues_table}` i ON r.issue_id = i.id
             LEFT JOIN `{$this->books_table}` b ON i.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON r.user_id = u.ID
             WHERE r.status = 'pending'
             ORDER BY r.requested_at DESC"
        ) ?: array(); // phpcs:ignore
    }

    /**
     * Insert a renewal request.
     *
     * @param int $issue_id Issue ID.
     * @param int $user_id  User ID.
     * @return int|false
     */
    public function insert_renewal_request( int $issue_id, int $user_id ) {
        global $wpdb;
        $result = $wpdb->insert(
            $this->renewals_table,
            array(
                'issue_id'     => $issue_id,
                'user_id'      => $user_id,
                'requested_at' => current_time( 'mysql' ),
                'status'       => 'pending',
            ),
            array( '%d', '%d', '%s', '%s' )
        ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Approve a renewal.
     *
     * @param int    $renewal_id  Renewal ID.
     * @param string $new_due_date New due date.
     * @return bool
     */
    public function approve_renewal( int $renewal_id, string $new_due_date ): bool {
        global $wpdb;

        $renewal = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$this->renewals_table}` WHERE id = %d",
            $renewal_id
        ) );

        if ( ! $renewal ) {
            return false;
        }

        // Update renewal record.
        $wpdb->update(
            $this->renewals_table,
            array(
                'status'       => 'approved',
                'approved_by'  => get_current_user_id(),
                'approved_at'  => current_time( 'mysql' ),
                'new_due_date' => sanitize_text_field( $new_due_date ),
            ),
            array( 'id' => $renewal_id ),
            array( '%s', '%d', '%s', '%s' ),
            array( '%d' )
        ); // phpcs:ignore

        // Update the issue record.
        return (bool) $wpdb->update(
            $this->issues_table,
            array(
                'due_date'   => sanitize_text_field( $new_due_date ),
                'status'     => 'renewed',
                'updated_at' => current_time( 'mysql' ),
            ),
            array( 'id' => $renewal->issue_id ),
            array( '%s', '%s', '%s' ),
            array( '%d' )
        ); // phpcs:ignore
    }
}
