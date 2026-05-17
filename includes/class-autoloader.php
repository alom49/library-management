<?php
/**
 * PSR-4-style autoloader for SPST Library classes.
 *
 * Maps class names prefixed with SPST_Library_ to the includes/ and modules/ directories.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Autoloader
 */
class SPST_Library_Autoloader {

    /**
     * Register the autoloader with SPL.
     */
    public static function register(): void {
        spl_autoload_register( array( __CLASS__, 'load' ) );
    }

    /**
     * Attempt to load the file for the given class name.
     *
     * @param string $class_name Fully qualified class name.
     */
    public static function load( string $class_name ): void {
        // Only handle classes that start with SPST_Library or SPST_DB.
        if ( 0 !== strpos( $class_name, 'SPST_' ) ) {
            return;
        }

        // Map class names to file paths.
        $map = self::get_class_map();

        if ( isset( $map[ $class_name ] ) ) {
            $file = SPST_LIB_PATH . $map[ $class_name ];
            if ( file_exists( $file ) ) {
                require_once $file;
                return;
            }
        }

        // Fallback: Attempt to guess the file path dynamically.
        // e.g., SPST_Library_Shortcodes -> includes/class-shortcodes.php
        $base_name = strtolower( str_replace( '_', '-', str_replace( array( 'SPST_Library_', 'SPST_DB_', 'SPST_' ), '', $class_name ) ) );
        
        $possible_paths = array(
            SPST_LIB_PATH . 'includes/class-' . $base_name . '.php',
            SPST_LIB_PATH . 'includes/database/class-db-' . $base_name . '.php',
            SPST_LIB_PATH . 'modules/' . $base_name . '/class-' . $base_name . '-manager.php',
            SPST_LIB_PATH . 'admin/class-' . $base_name . '.php',
        );

        foreach ( $possible_paths as $path ) {
            if ( file_exists( $path ) ) {
                require_once $path;
                return;
            }
        }
    }

    /**
     * Returns the full class-name → relative-file-path map.
     *
     * @return array<string,string>
     */
    private static function get_class_map(): array {
        return array(
            // Core.
            'SPST_Library'                     => 'includes/class-spst-library.php',
            'SPST_Library_Activator'           => 'includes/class-activator.php',
            'SPST_Library_Deactivator'         => 'includes/class-deactivator.php',
            'SPST_Library_Roles'               => 'includes/class-roles.php',
            'SPST_Library_Ajax'                => 'includes/class-ajax.php',
            'SPST_Library_Security'            => 'includes/class-security.php',
            'SPST_Library_Helpers'             => 'includes/class-helpers.php',
            'SPST_Library_API'                 => 'includes/class-api.php',

            // Database.
            'SPST_DB_Books'                    => 'includes/database/class-db-books.php',
            'SPST_DB_Issues'                   => 'includes/database/class-db-issues.php',
            'SPST_DB_Members'                  => 'includes/database/class-db-members.php',
            'SPST_DB_Fines'                    => 'includes/database/class-db-fines.php',
            'SPST_DB_Digital'                  => 'includes/database/class-db-digital.php',
            'SPST_DB_Notifications'            => 'includes/database/class-db-notifications.php',
            'SPST_DB_Bookings'                 => 'includes/database/class-db-bookings.php',
            'SPST_DB_Reports'                  => 'includes/database/class-db-reports.php',

            // Modules.
            'SPST_Books_Manager'               => 'modules/books/class-books-manager.php',
            'SPST_Issue_Manager'               => 'modules/issues/class-issue-manager.php',
            'SPST_QR_Generator'                => 'modules/qr/class-qr-generator.php',
            'SPST_Digital_Manager'             => 'modules/digital/class-digital-manager.php',
            'SPST_Membership_Manager'          => 'modules/membership/class-membership-manager.php',
            'SPST_Payment_Manager'             => 'modules/payment/class-payment-manager.php',
            'SPST_Notification_Manager'        => 'modules/notifications/class-notification-manager.php',
            'SPST_Reports_Manager'             => 'modules/reports/class-reports-manager.php',
            'SPST_Analytics'                   => 'modules/analytics/class-analytics.php',
            'SPST_Booking_Manager'             => 'modules/booking/class-booking-manager.php',

            // Frontend Shortcodes.
            'SPST_Library_Shortcodes'          => 'includes/class-shortcodes.php',

            // Admin.
            'SPST_Library_Admin'               => 'admin/class-admin.php',
        );
    }
}
