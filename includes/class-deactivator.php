<?php
/**
 * Plugin deactivation handler.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Deactivator
 */
class SPST_Library_Deactivator {

    /**
     * Run on plugin deactivation.
     */
    public static function deactivate(): void {
        // Remove scheduled cron event.
        $timestamp = wp_next_scheduled( 'spst_library_daily_cron' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'spst_library_daily_cron' );
        }

        // Flush rewrite rules.
        flush_rewrite_rules();

        // Clear any stale transients.
        delete_transient( 'spst_library_activated' );
        delete_transient( 'spst_library_stats_cache' );
        delete_transient( 'spst_library_popular_books' );
    }
}
