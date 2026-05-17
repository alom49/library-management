<?php
/**
 * Notification Manager — sends email, SMS placeholder, WhatsApp placeholder.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Notification_Manager {
    private SPST_DB_Notifications $db;

    public function __construct() {
        $this->db = new SPST_DB_Notifications();
    }

    public function send_due_date_reminders(): void {
        global $wpdb;
        $tomorrow = date( 'Y-m-d', strtotime( '+1 day' ) );
        $issues   = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.*, b.title AS book_title, u.display_name, u.user_email
             FROM `{$wpdb->prefix}spst_issues` i
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON i.book_id = b.id
             LEFT JOIN `{$wpdb->users}` u ON i.user_id = u.ID
             WHERE i.due_date = %s AND i.status = 'issued'",
            $tomorrow
        ) ); // phpcs:ignore

        foreach ( $issues as $issue ) {
            $this->send_email(
                $issue->user_email,
                __( 'Book Due Tomorrow — SPST Library', 'spst-library' ),
                sprintf( __( 'Dear %s, your book <strong>"%s"</strong> is due tomorrow (%s). Please return it to avoid fines.', 'spst-library' ),
                    esc_html( $issue->display_name ),
                    esc_html( $issue->book_title ),
                    SPST_Library_Helpers::format_date( $issue->due_date )
                )
            );
        }
    }

    public function send_membership_expiry_alerts(): void {
        $db_members = new SPST_DB_Members();
        $expiring   = $db_members->get_expiring_soon( 7 );
        foreach ( $expiring as $m ) {
            $this->send_email(
                $m->user_email,
                __( 'Membership Expiring Soon — SPST Library', 'spst-library' ),
                sprintf( __( 'Dear %s, your library membership expires on %s. Please renew it to continue accessing library services.', 'spst-library' ),
                    esc_html( $m->display_name ),
                    SPST_Library_Helpers::format_date( $m->expiry_date )
                )
            );
        }
    }

    public function send_email( string $to, string $subject, string $message ): bool {
        if ( ! is_email( $to ) ) return false;
        $settings = get_option( 'spst_library_settings', array() );
        if ( empty( $settings['email_notifications'] ) ) return false;

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $lib_name = $settings['library_name'] ?? 'SPST Library';
        $lib_email = $settings['library_email'] ?? get_option( 'admin_email' );
        $headers[] = "From: {$lib_name} <{$lib_email}>";

        $html = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;padding:20px;background:#f8f9fa;border-radius:8px;">'
              . '<div style="background:linear-gradient(135deg,#1a237e,#283593);padding:20px;border-radius:8px 8px 0 0;text-align:center;">'
              . '<h2 style="color:#fff;margin:0;">📚 ' . esc_html( $lib_name ) . '</h2></div>'
              . '<div style="background:#fff;padding:24px;border-radius:0 0 8px 8px;">'
              . wpautop( $message )
              . '<hr style="border:none;border-top:1px solid #e9ecef;margin:20px 0;">'
              . '<p style="color:#6c757d;font-size:12px;text-align:center;">This is an automated message from ' . esc_html( $lib_name ) . '. Please do not reply.</p>'
              . '</div></div>';

        return wp_mail( $to, wp_strip_all_tags( $subject ), $html, $headers );
    }
}
