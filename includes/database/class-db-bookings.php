<?php
/**
 * Database layer for Reading Room Bookings.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_DB_Bookings {
    private string $rooms_table;
    private string $bookings_table;

    public function __construct() {
        global $wpdb;
        $this->rooms_table    = $wpdb->prefix . 'spst_reading_room';
        $this->bookings_table = $wpdb->prefix . 'spst_bookings';
    }

    public function get_rooms(): array {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM `{$this->rooms_table}` WHERE is_active = 1 ORDER BY name ASC" ) ?: array(); // phpcs:ignore
    }

    public function get_bookings( array $args = array() ): array {
        global $wpdb;
        $defaults = array( 'user_id' => 0, 'room_id' => 0, 'date' => '', 'status' => '', 'per_page' => 20, 'offset' => 0 );
        $args   = wp_parse_args( $args, $defaults );
        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['user_id'] ) )  { $where[] = 'b.user_id = %d'; $params[] = $args['user_id']; }
        if ( ! empty( $args['room_id'] ) )  { $where[] = 'b.room_id = %d'; $params[] = $args['room_id']; }
        if ( ! empty( $args['date'] ) )     { $where[] = 'b.booking_date = %s'; $params[] = $args['date']; }
        if ( ! empty( $args['status'] ) )   { $where[] = 'b.status = %s'; $params[] = $args['status']; }

        $w   = implode( ' AND ', $where );
        $sql = "SELECT b.*, r.name AS room_name, u.display_name AS member_name
                FROM `{$this->bookings_table}` b
                LEFT JOIN `{$this->rooms_table}` r ON b.room_id = r.id
                LEFT JOIN `{$wpdb->users}` u ON b.user_id = u.ID
                WHERE {$w} ORDER BY b.booking_date DESC, b.start_time ASC
                LIMIT %d OFFSET %d";
        $params[] = $args['per_page'];
        $params[] = $args['offset'];
        $items    = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore
        $total    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$this->bookings_table}` b WHERE {$w}", array_slice( $params, 0, -2 ) ) ); // phpcs:ignore
        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    public function insert_booking( array $data ): int|false {
        global $wpdb;
        // Check slot availability.
        $conflict = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$this->bookings_table}`
             WHERE room_id = %d AND booking_date = %s AND status != 'cancelled'
             AND start_time < %s AND end_time > %s",
            $data['room_id'], $data['booking_date'], $data['end_time'], $data['start_time']
        ) ); // phpcs:ignore
        if ( $conflict ) return false;

        $wpdb->insert( $this->bookings_table, array(
            'room_id'      => absint( $data['room_id'] ),
            'user_id'      => absint( $data['user_id'] ),
            'booking_date' => sanitize_text_field( $data['booking_date'] ),
            'start_time'   => sanitize_text_field( $data['start_time'] ),
            'end_time'     => sanitize_text_field( $data['end_time'] ),
            'seat_no'      => absint( $data['seat_no'] ?? 0 ) ?: null,
            'purpose'      => sanitize_text_field( $data['purpose'] ?? '' ),
            'status'       => 'pending',
            'created_at'   => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $wpdb->insert_id ? (int) $wpdb->insert_id : false;
    }

    public function update_status( int $booking_id, string $status ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->bookings_table,
            array( 'status' => sanitize_text_field( $status ) ),
            array( 'id' => $booking_id ),
            array( '%s' ), array( '%d' )
        ); // phpcs:ignore
    }
}
