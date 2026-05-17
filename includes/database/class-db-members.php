<?php
/**
 * Database layer for Memberships and Membership Plans.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_DB_Members {

    private string $memberships_table;
    private string $plans_table;

    public function __construct() {
        global $wpdb;
        $this->memberships_table = $wpdb->prefix . 'spst_memberships';
        $this->plans_table       = $wpdb->prefix . 'spst_member_plans';
    }

    public function get_memberships( array $args = array() ): array {
        global $wpdb;
        $defaults = array( 'user_id' => 0, 'status' => '', 'per_page' => 20, 'offset' => 0 );
        $args   = wp_parse_args( $args, $defaults );
        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['user_id'] ) ) { $where[] = 'm.user_id = %d'; $params[] = $args['user_id']; }
        if ( ! empty( $args['status'] ) )  { $where[] = 'm.status = %s'; $params[] = $args['status']; }

        $w   = implode( ' AND ', $where );
        $sql = "SELECT m.*, u.display_name, u.user_email, p.name AS plan_name, p.duration_days, p.max_books
                FROM `{$this->memberships_table}` m
                LEFT JOIN `{$wpdb->users}` u ON m.user_id = u.ID
                LEFT JOIN `{$this->plans_table}` p ON m.plan_id = p.id
                WHERE {$w} ORDER BY m.created_at DESC LIMIT %d OFFSET %d";
        $params[] = $args['per_page'];
        $params[] = $args['offset'];
        $items    = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore
        $total    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$this->memberships_table}` m WHERE {$w}", array_slice( $params, 0, -2 ) ) ); // phpcs:ignore
        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    public function get_user_membership( int $user_id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT m.*, p.name AS plan_name, p.max_books, p.price, p.duration_days
             FROM `{$this->memberships_table}` m
             LEFT JOIN `{$this->plans_table}` p ON m.plan_id = p.id
             WHERE m.user_id = %d AND m.status = 'active'
             ORDER BY m.expiry_date DESC LIMIT 1",
            $user_id
        ) );
    }

    public function insert_membership( array $data ): int|false {
        global $wpdb;
        $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$this->plans_table}` WHERE id = %d", absint( $data['plan_id'] ) ) );
        if ( ! $plan ) return false;

        $start  = current_time( 'Y-m-d' );
        $expiry = date( 'Y-m-d', strtotime( "+{$plan->duration_days} days" ) );

        $wpdb->insert( $this->memberships_table, array(
            'user_id'        => absint( $data['user_id'] ),
            'plan_id'        => absint( $data['plan_id'] ),
            'member_card_no' => SPST_Library_Helpers::generate_card_number(),
            'start_date'     => $start,
            'expiry_date'    => $expiry,
            'status'         => 'pending',
            'id_doc_type'    => sanitize_text_field( $data['id_doc_type'] ?? '' ),
            'id_doc_path'    => sanitize_text_field( $data['id_doc_path'] ?? '' ),
            'created_at'     => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $wpdb->insert_id ? (int) $wpdb->insert_id : false;
    }

    public function approve_membership( int $membership_id ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->memberships_table,
            array( 'status' => 'active', 'approved_by' => get_current_user_id(), 'approved_at' => current_time( 'mysql' ) ),
            array( 'id' => $membership_id ),
            array( '%s', '%d', '%s' ), array( '%d' )
        ); // phpcs:ignore
    }

    public function get_plans( bool $active_only = true ): array {
        global $wpdb;
        $where = $active_only ? "WHERE is_active = 1" : "";
        return $wpdb->get_results( "SELECT * FROM `{$this->plans_table}` {$where} ORDER BY price ASC" ) ?: array(); // phpcs:ignore
    }

    public function get_expiring_soon( int $days = 7 ): array {
        global $wpdb;
        $future = date( 'Y-m-d', strtotime( "+{$days} days" ) );
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT m.*, u.display_name, u.user_email FROM `{$this->memberships_table}` m
             LEFT JOIN `{$wpdb->users}` u ON m.user_id = u.ID
             WHERE m.status = 'active' AND m.expiry_date <= %s",
            $future
        ) ) ?: array(); // phpcs:ignore
    }

    /** Alias expected by members-manage.php and dashboard views. */
    public function get_all_memberships( array $args = array() ): array {
        global $wpdb;
        $limit  = absint( $args['limit'] ?? 200 );
        $status = sanitize_text_field( $args['status'] ?? '' );
        $where  = $status ? $wpdb->prepare( "WHERE m.status = %s", $status ) : '';
        return $wpdb->get_results( "
            SELECT m.*,
                   m.member_card_no AS membership_no,
                   u.display_name   AS member_name,
                   u.user_email     AS member_email,
                   p.name           AS plan_name,
                   ( SELECT COUNT(*) FROM `{$wpdb->prefix}spst_issues` i WHERE i.user_id = m.user_id ) AS total_issues
            FROM `{$this->memberships_table}` m
            LEFT JOIN `{$wpdb->users}` u ON m.user_id = u.ID
            LEFT JOIN `{$this->plans_table}` p ON m.plan_id = p.id
            {$where}
            ORDER BY m.created_at DESC
            LIMIT {$limit}
        " ) ?: array(); // phpcs:ignore
    }

    /** Alias expected by members-manage.php expiry alerts. */
    public function get_expiring_memberships( int $days = 30 ): array {
        return $this->get_expiring_soon( $days );
    }

    /** Get a single plan by ID. */
    public function get_plan( int $plan_id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$this->plans_table}` WHERE id = %d",
            $plan_id
        ) );
    }

    /** Insert a new plan. */
    public function insert_plan( array $data ): int|false {
        global $wpdb;
        $result = $wpdb->insert( $this->plans_table, array(
            'name'          => sanitize_text_field( $data['name'] ?? '' ),
            'duration_days' => absint( $data['duration_days'] ?? 30 ),
            'max_books'     => absint( $data['max_books'] ?? 1 ),
            'price'         => floatval( $data['price'] ?? 0 ),
            'is_active'     => isset( $data['is_active'] ) ? absint( $data['is_active'] ) : 1,
            'created_at'    => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /** Update a plan. */
    public function update_plan( int $id, array $data ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->plans_table,
            array(
                'name'          => sanitize_text_field( $data['name'] ?? '' ),
                'duration_days' => absint( $data['duration_days'] ?? 30 ),
                'max_books'     => absint( $data['max_books'] ?? 1 ),
                'price'         => floatval( $data['price'] ?? 0 ),
                'is_active'     => isset( $data['is_active'] ) ? absint( $data['is_active'] ) : 1,
            ),
            array( 'id' => $id ),
            array( '%s', '%d', '%d', '%f', '%d' ),
            array( '%d' )
        ); // phpcs:ignore
    }

    /** Delete a plan. */
    public function delete_plan( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( $this->plans_table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore
    }
}

