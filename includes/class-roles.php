<?php
/**
 * Registers all 11 custom WordPress user roles with capabilities.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Roles
 */
class SPST_Library_Roles {

    /**
     * All custom roles and their display names.
     *
     * @var array<string,string>
     */
    public static array $roles = array(
        'spst_principal'       => 'SPST Principal',
        'spst_director'        => 'SPST Director',
        'spst_librarian'       => 'SPST Librarian',
        'spst_asst_librarian'  => 'SPST Assistant Librarian',
        'spst_faculty'         => 'SPST Faculty',
        'spst_student'         => 'SPST Student',
        'spst_community_member' => 'SPST Community Member',
        'spst_guest_reader'    => 'SPST Guest Reader',
        'spst_accountant'      => 'SPST Accountant',
        'spst_digital_manager' => 'SPST Digital Library Manager',
    );

    /**
     * Register all roles. Called on activation.
     */
    public static function register_roles(): void {
        // Principal — view analytics, reports.
        add_role( 'spst_principal', 'SPST Principal', array(
            'read'                      => true,
            'spst_view_analytics'       => true,
            'spst_view_reports'         => true,
            'spst_view_all_books'       => true,
            'spst_view_members'         => true,
        ) );

        // Director — strategic analytics + financials.
        add_role( 'spst_director', 'SPST Director', array(
            'read'                      => true,
            'spst_view_analytics'       => true,
            'spst_view_reports'         => true,
            'spst_view_financials'      => true,
            'spst_view_all_books'       => true,
            'spst_view_members'         => true,
        ) );

        // Librarian — full library management.
        add_role( 'spst_librarian', 'SPST Librarian', array(
            'read'                      => true,
            'spst_manage_books'         => true,
            'spst_issue_books'          => true,
            'spst_return_books'         => true,
            'spst_manage_members'       => true,
            'spst_manage_fines'         => true,
            'spst_collect_fines'        => true,
            'spst_manage_shelves'       => true,
            'spst_view_reports'         => true,
            'spst_view_analytics'       => true,
            'spst_manage_categories'    => true,
            'spst_manage_digital'       => true,
            'spst_manage_bookings'      => true,
            'spst_manage_notifications' => true,
            'spst_generate_qr'          => true,
            'spst_view_all_books'       => true,
            'spst_manage_events'        => true,
        ) );

        // Assistant Librarian — limited librarian.
        add_role( 'spst_asst_librarian', 'SPST Assistant Librarian', array(
            'read'                      => true,
            'spst_issue_books'          => true,
            'spst_return_books'         => true,
            'spst_manage_members'       => true,
            'spst_view_reports'         => true,
            'spst_view_all_books'       => true,
            'spst_manage_bookings'      => true,
        ) );

        // Faculty.
        add_role( 'spst_faculty', 'SPST Faculty', array(
            'read'                      => true,
            'spst_request_books'        => true,
            'spst_reserve_books'        => true,
            'spst_view_digital'         => true,
            'spst_download_resources'   => true,
            'spst_recommend_books'      => true,
            'spst_view_own_history'     => true,
            'spst_book_reading_room'    => true,
        ) );

        // Student.
        add_role( 'spst_student', 'SPST Student', array(
            'read'                      => true,
            'spst_view_own_issues'      => true,
            'spst_reserve_books'        => true,
            'spst_view_digital'         => true,
            'spst_download_resources'   => true,
            'spst_view_own_fines'       => true,
            'spst_pay_fines'            => true,
            'spst_view_own_history'     => true,
            'spst_book_reading_room'    => true,
            'spst_view_recommendations' => true,
        ) );

        // Community Member.
        add_role( 'spst_community_member', 'SPST Community Member', array(
            'read'                      => true,
            'spst_view_own_issues'      => true,
            'spst_view_digital'         => true,
            'spst_view_own_fines'       => true,
            'spst_pay_fines'            => true,
            'spst_pay_membership'       => true,
            'spst_book_reading_room'    => true,
        ) );

        // Guest Reader.
        add_role( 'spst_guest_reader', 'SPST Guest Reader', array(
            'read'                      => true,
            'spst_browse_catalog'       => true,
            'spst_book_reading_room'    => true,
        ) );

        // Accountant.
        add_role( 'spst_accountant', 'SPST Accountant', array(
            'read'                      => true,
            'spst_view_payments'        => true,
            'spst_collect_fines'        => true,
            'spst_view_financials'      => true,
            'spst_generate_invoices'    => true,
            'spst_view_members'         => true,
            'spst_manage_memberships'   => true,
            'spst_export_reports'       => true,
        ) );

        // Digital Library Manager.
        add_role( 'spst_digital_manager', 'SPST Digital Library Manager', array(
            'read'                      => true,
            'spst_manage_digital'       => true,
            'spst_upload_resources'     => true,
            'spst_view_download_logs'   => true,
            'spst_manage_access_perms'  => true,
            'spst_view_analytics'       => true,
        ) );
    }

    /**
     * Check if the current user has a specific SPST capability.
     *
     * @param string $cap Capability slug.
     * @return bool
     */
    public static function current_user_can( string $cap ): bool {
        return current_user_can( $cap ) || current_user_can( 'manage_options' );
    }

    /**
     * Get the primary SPST role of the current user.
     *
     * @param int|null $user_id User ID (defaults to current user).
     * @return string Role slug or 'subscriber' if none.
     */
    public static function get_user_role( ?int $user_id = null ): string {
        $user = $user_id ? get_user_by( 'id', $user_id ) : wp_get_current_user();
        if ( ! $user || ! $user->exists() ) {
            return 'subscriber';
        }

        // Administrator gets super-admin treatment.
        if ( in_array( 'administrator', (array) $user->roles, true ) ) {
            return 'administrator';
        }

        // Return the first SPST role found.
        foreach ( (array) $user->roles as $role ) {
            if ( isset( self::$roles[ $role ] ) ) {
                return $role;
            }
        }

        return 'subscriber';
    }

    /**
     * Determine the correct dashboard page slug for a user role.
     *
     * @param string $role Role slug.
     * @return string Admin page slug.
     */
    public static function get_dashboard_slug( string $role ): string {
        $map = array(
            'administrator'        => 'spst-library',
            'spst_principal'       => 'spst-library-principal',
            'spst_director'        => 'spst-library-director',
            'spst_librarian'       => 'spst-library-librarian',
            'spst_asst_librarian'  => 'spst-library-asst-librarian',
            'spst_faculty'         => 'spst-library-faculty',
            'spst_student'         => 'spst-library-student',
            'spst_community_member' => 'spst-library-community',
            'spst_guest_reader'    => 'spst-library-guest',
            'spst_accountant'      => 'spst-library-accountant',
            'spst_digital_manager' => 'spst-library-digital',
        );
        return $map[ $role ] ?? 'spst-library';
    }
}
