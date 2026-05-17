<?php
/**
 * Runs on plugin uninstall (deletion from WP admin).
 * Removes all custom tables and plugin options.
 *
 * @package SPST_Library
 */

// Only run when uninstalling via WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Drop all custom tables.
$tables = array(
    'spst_books',
    'spst_book_authors',
    'spst_book_categories',
    'spst_shelves',
    'spst_issues',
    'spst_returns',
    'spst_renewals',
    'spst_fines',
    'spst_fine_payments',
    'spst_memberships',
    'spst_member_plans',
    'spst_digital_resources',
    'spst_download_logs',
    'spst_notifications',
    'spst_notification_logs',
    'spst_reading_room',
    'spst_bookings',
    'spst_activity_logs',
    'spst_payments',
    'spst_book_reviews',
    'spst_reading_history',
    'spst_events',
);

foreach ( $tables as $table ) {
    $wpdb->query( "DROP TABLE IF EXISTS `{$wpdb->prefix}{$table}`" ); // phpcs:ignore
}

// Remove all plugin options.
$options = array(
    'spst_library_version',
    'spst_library_settings',
    'spst_library_fine_rate',
    'spst_library_student_issue_days',
    'spst_library_faculty_issue_days',
    'spst_library_email_settings',
    'spst_library_sms_settings',
    'spst_library_payment_settings',
    'spst_library_membership_plans',
    'spst_library_db_version',
);

foreach ( $options as $option ) {
    delete_option( $option );
}

// Remove custom user roles.
$roles_to_remove = array(
    'spst_librarian',
    'spst_asst_librarian',
    'spst_faculty',
    'spst_student',
    'spst_community_member',
    'spst_guest_reader',
    'spst_accountant',
    'spst_digital_manager',
    'spst_principal',
    'spst_director',
);

foreach ( $roles_to_remove as $role ) {
    remove_role( $role );
}
