<?php
/**
 * Database layer for Notifications.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_DB_Notifications {
    private string $table;
    private string $logs_table;

    public function __construct() {
        global $wpdb;
        $this->table      = $wpdb->prefix . 'spst_notifications';
        $this->logs_table = $wpdb->prefix . 'spst_notification_logs';
    }

    public function queue( int $user_id, string $type, string $subject, string $message, ?string $scheduled_at = null ): int|false {
        global $wpdb;
        $wpdb->insert( $this->table, array(
            'user_id'      => $user_id,
            'type'         => $type,
            'subject'      => sanitize_text_field( $subject ),
            'message'      => wp_kses_post( $message ),
            'status'       => 'pending',
            'scheduled_at' => $scheduled_at ?? current_time( 'mysql' ),
            'created_at'   => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $wpdb->insert_id ? (int) $wpdb->insert_id : false;
    }

    public function get_pending( int $limit = 50 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT n.*, u.display_name, u.user_email FROM `{$this->table}` n
             LEFT JOIN `{$wpdb->users}` u ON n.user_id = u.ID
             WHERE n.status = 'pending' AND (n.scheduled_at IS NULL OR n.scheduled_at <= %s)
             ORDER BY n.created_at ASC LIMIT %d",
            current_time( 'mysql' ),
            $limit
        ) ) ?: array(); // phpcs:ignore
    }

    public function mark_sent( int $notification_id, string $recipient = '', string $response = '' ): void {
        global $wpdb;
        $wpdb->update( $this->table,
            array( 'status' => 'sent', 'sent_at' => current_time( 'mysql' ) ),
            array( 'id' => $notification_id ),
            array( '%s', '%s' ), array( '%d' )
        ); // phpcs:ignore
        $wpdb->insert( $this->logs_table, array(
            'notification_id' => $notification_id,
            'recipient'       => sanitize_text_field( $recipient ),
            'response'        => sanitize_textarea_field( $response ),
            'sent_at'         => current_time( 'mysql' ),
        ) ); // phpcs:ignore
    }

    public function mark_failed( int $notification_id, string $response = '' ): void {
        global $wpdb;
        $wpdb->update( $this->table,
            array( 'status' => 'failed' ),
            array( 'id' => $notification_id ),
            array( '%s' ), array( '%d' )
        ); // phpcs:ignore
    }

    public function get_user_notifications( int $user_id, int $limit = 10 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `{$this->table}` WHERE user_id = %d ORDER BY created_at DESC LIMIT %d",
            $user_id, $limit
        ) ) ?: array(); // phpcs:ignore
    }
}
