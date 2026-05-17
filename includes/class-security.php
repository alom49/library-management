<?php
/**
 * Security helpers: nonces, sanitization, XSS escaping, capability checks, activity logging.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Security
 */
class SPST_Library_Security {

    /**
     * Verify a nonce from an AJAX request and die if invalid.
     *
     * @param string $action Nonce action string.
     * @param string $nonce_key POST key where nonce is stored.
     */
    public static function verify_nonce( string $action, string $nonce_key = 'nonce' ): void {
        $nonce = isset( $_POST[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, $action ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'spst-library' ) ), 403 );
        }
    }

    /**
     * Verify GET nonce.
     *
     * @param string $action Nonce action.
     * @param string $nonce_key GET key.
     */
    public static function verify_get_nonce( string $action, string $nonce_key = 'nonce' ): void {
        $nonce = isset( $_GET[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $nonce_key ] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, $action ) ) {
            wp_die( esc_html__( 'Security check failed.', 'spst-library' ), 403 );
        }
    }

    /**
     * Check if current user has a capability, die with JSON error if not.
     *
     * @param string $capability WordPress capability.
     */
    public static function require_capability( string $capability ): void {
        if ( ! current_user_can( $capability ) && ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'spst-library' ) ), 403 );
        }
    }

    /**
     * Check capability and die with wp_die() (for page-level access).
     *
     * @param string $capability Capability.
     */
    public static function require_capability_page( string $capability ): void {
        if ( ! current_user_can( $capability ) && ! current_user_can( 'manage_options' ) ) {
            wp_die(
                esc_html__( 'You do not have sufficient permissions to access this page.', 'spst-library' ),
                esc_html__( 'Access Denied', 'spst-library' ),
                array( 'response' => 403 )
            );
        }
    }

    /**
     * Log a user activity to the activity_logs table.
     *
     * @param string   $action      Short action identifier (e.g., 'book_issued').
     * @param string   $description Human-readable description.
     * @param int|null $user_id     User ID (defaults to current user).
     */
    public static function log_activity( string $action, string $description = '', ?int $user_id = null ): void {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . 'spst_activity_logs',
            array(
                'user_id'     => $user_id ?? get_current_user_id(),
                'action'      => sanitize_text_field( $action ),
                'description' => sanitize_textarea_field( $description ),
                'ip_address'  => self::get_client_ip(),
                'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
                'created_at'  => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s' )
        ); // phpcs:ignore
    }

    /**
     * Get the client IP address safely.
     *
     * @return string
     */
    public static function get_client_ip(): string {
        $keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
        foreach ( $keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // Take first IP in case of multiple (forwarded headers).
                $ip = explode( ',', $ip )[0];
                if ( filter_var( trim( $ip ), FILTER_VALIDATE_IP ) ) {
                    return trim( $ip );
                }
            }
        }
        return '0.0.0.0';
    }

    /**
     * Sanitize a string input safely.
     *
     * @param string $key POST or GET key.
     * @param string $source 'post' or 'get'.
     * @return string
     */
    public static function sanitize_input( string $key, string $source = 'post' ): string {
        $data = 'get' === $source ? $_GET : $_POST;
        return isset( $data[ $key ] ) ? sanitize_text_field( wp_unslash( $data[ $key ] ) ) : '';
    }

    /**
     * Sanitize a textarea input.
     *
     * @param string $key POST key.
     * @return string
     */
    public static function sanitize_textarea( string $key ): string {
        return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
    }

    /**
     * Sanitize an integer input.
     *
     * @param string $key POST or GET key.
     * @param string $source 'post' or 'get'.
     * @return int
     */
    public static function sanitize_int( string $key, string $source = 'post' ): int {
        $data = 'get' === $source ? $_GET : $_POST;
        return isset( $data[ $key ] ) ? absint( $data[ $key ] ) : 0;
    }

    /**
     * Sanitize a decimal number.
     *
     * @param string $key POST key.
     * @return float
     */
    public static function sanitize_decimal( string $key ): float {
        return isset( $_POST[ $key ] ) ? (float) sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : 0.0;
    }

    /**
     * Sanitize an email address.
     *
     * @param string $key POST key.
     * @return string
     */
    public static function sanitize_email_input( string $key ): string {
        return isset( $_POST[ $key ] ) ? sanitize_email( wp_unslash( $_POST[ $key ] ) ) : '';
    }

    /**
     * Generate and return a nonce field HTML string for forms.
     *
     * @param string $action Nonce action.
     * @return string HTML nonce field.
     */
    public static function nonce_field( string $action ): string {
        return wp_nonce_field( $action, 'nonce', true, false );
    }
}
