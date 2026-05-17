<?php
/**
 * Booking Manager — handles reading room bookings.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Booking_Manager {
    private SPST_DB_Bookings $db;

    public function __construct() {
        $this->db = new SPST_DB_Bookings();
    }

    public function get_rooms(): array {
        return $this->db->get_rooms();
    }

    public function book_slot( array $data ): array {
        if ( empty( $data['room_id'] ) || empty( $data['booking_date'] ) || empty( $data['start_time'] ) || empty( $data['end_time'] ) ) {
            return array( 'success' => false, 'message' => __( 'Please fill in all required fields.', 'spst-library' ) );
        }
        $data['user_id'] = $data['user_id'] ?? get_current_user_id();
        $booking_id = $this->db->insert_booking( $data );
        if ( false === $booking_id ) {
            return array( 'success' => false, 'message' => __( 'This time slot is already booked. Please choose another.', 'spst-library' ) );
        }
        SPST_Library_Security::log_activity( 'room_booked', "Booked reading room #{$data['room_id']} on {$data['booking_date']}" );
        return array( 'success' => true, 'message' => __( 'Room booked successfully. Pending confirmation.', 'spst-library' ), 'booking_id' => $booking_id );
    }

    public function get_bookings( array $args = array() ): array {
        return $this->db->get_bookings( $args );
    }

    public function confirm_booking( int $booking_id ): bool {
        return $this->db->update_status( $booking_id, 'confirmed' );
    }

    public function cancel_booking( int $booking_id ): bool {
        return $this->db->update_status( $booking_id, 'cancelled' );
    }
}
