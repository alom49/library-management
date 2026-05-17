<?php
/**
 * Admin panel bootstrap — registers all menu pages per role.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Admin
 */
class SPST_Library_Admin {

    public function __construct() {
        add_action( 'admin_menu',             array( $this, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts',  array( $this, 'enqueue_assets' ) );
        add_action( 'admin_body_class',       array( $this, 'admin_body_class' ) );
    }

    /**
     * Register all admin menus based on user role.
     */
    public function register_menus(): void {
        $role = SPST_Library_Roles::get_user_role();

        // Top-level menu icon (book emoji encoded as dashicon alternative).
        $icon = 'dashicons-book-alt';

        switch ( $role ) {

            case 'administrator':
                $this->register_super_admin_menu( $icon );
                break;

            case 'spst_principal':
                add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-principal', array( $this, 'page_principal' ), $icon, 3 );
                break;

            case 'spst_director':
                add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-director', array( $this, 'page_director' ), $icon, 3 );
                break;

            case 'spst_librarian':
                $this->register_librarian_menu( $icon );
                break;

            case 'spst_asst_librarian':
                $this->register_asst_librarian_menu( $icon );
                break;

            case 'spst_faculty':
                add_menu_page( __( 'My Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-faculty', array( $this, 'page_faculty' ), $icon, 3 );
                break;

            case 'spst_student':
                add_menu_page( __( 'My Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-student', array( $this, 'page_student' ), $icon, 3 );
                break;

            case 'spst_community_member':
                add_menu_page( __( 'My Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-community', array( $this, 'page_community' ), $icon, 3 );
                break;

            case 'spst_guest_reader':
                add_menu_page( __( 'Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'read', 'spst-library-guest', array( $this, 'page_guest' ), $icon, 3 );
                break;

            case 'spst_accountant':
                $this->register_accountant_menu( $icon );
                break;

            case 'spst_digital_manager':
                $this->register_digital_manager_menu( $icon );
                break;
        }
    }

    // ── Super Admin (Administrator) full menu ──────────────────────────────

    private function register_super_admin_menu( string $icon ): void {
        add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'SPST Library', 'spst-library' ), 'manage_options', 'spst-library', array( $this, 'page_super_admin' ), $icon, 3 );

        add_submenu_page( 'spst-library', __( 'Dashboard', 'spst-library' ),       __( 'Dashboard', 'spst-library' ),        'manage_options', 'spst-library',                 array( $this, 'page_super_admin' ) );
        add_submenu_page( 'spst-library', __( 'Books', 'spst-library' ),            __( 'All Books', 'spst-library' ),         'manage_options', 'spst-library-books',           array( $this, 'page_books_list' ) );
        add_submenu_page( 'spst-library', __( 'Add Book', 'spst-library' ),         __( 'Add Book', 'spst-library' ),          'manage_options', 'spst-library-add-book',        array( $this, 'page_add_book' ) );
        add_submenu_page( 'spst-library', __( 'Issue Book', 'spst-library' ),       __( 'Issue Book', 'spst-library' ),        'manage_options', 'spst-library-issue',           array( $this, 'page_issue_book' ) );
        add_submenu_page( 'spst-library', __( 'Return Book', 'spst-library' ),      __( 'Return Book', 'spst-library' ),       'manage_options', 'spst-library-return',          array( $this, 'page_return_book' ) );
        add_submenu_page( 'spst-library', __( 'Issue History', 'spst-library' ),    __( 'Issue History', 'spst-library' ),     'manage_options', 'spst-library-history',         array( $this, 'page_issue_history' ) );
        add_submenu_page( 'spst-library', __( 'Members', 'spst-library' ),          __( 'Members', 'spst-library' ),           'manage_options', 'spst-library-members',         array( $this, 'page_members_list' ) );
        add_submenu_page( 'spst-library', __( 'Add Member', 'spst-library' ),       __( 'Add Member', 'spst-library' ),        'manage_options', 'spst-library-add-member',      array( $this, 'page_add_member' ) );
        add_submenu_page( 'spst-library', __( 'Digital Library', 'spst-library' ),  __( 'Digital Library', 'spst-library' ),   'manage_options', 'spst-library-digital',         array( $this, 'page_digital_manager' ) );
        add_submenu_page( 'spst-library', __( 'Reports', 'spst-library' ),          __( 'Reports', 'spst-library' ),           'manage_options', 'spst-library-reports',         array( $this, 'page_reports' ) );
        add_submenu_page( 'spst-library', __( 'Analytics', 'spst-library' ),        __( 'Analytics', 'spst-library' ),         'manage_options', 'spst-library-analytics',       array( $this, 'page_analytics' ) );
        add_submenu_page( 'spst-library', __( 'Reading Rooms', 'spst-library' ),    __( 'Reading Rooms', 'spst-library' ),     'manage_options', 'spst-library-bookings',        array( $this, 'page_bookings' ) );
        add_submenu_page( 'spst-library', __( 'Notifications', 'spst-library' ),    __( 'Notifications', 'spst-library' ),     'manage_options', 'spst-library-notifications',   array( $this, 'page_notifications' ) );
        add_submenu_page( 'spst-library', __( 'Master Data', 'spst-library' ),      __( 'Master Data', 'spst-library' ),       'manage_options', 'spst-library-master-data',     array( $this, 'page_master_data' ) );
        add_submenu_page( 'spst-library', __( 'Settings', 'spst-library' ),         __( 'Settings', 'spst-library' ),          'manage_options', 'spst-library-settings',        array( $this, 'page_settings' ) );
    }

    // ── Librarian menu ────────────────────────────────────────────────────

    private function register_librarian_menu( string $icon ): void {
        add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'spst_issue_books', 'spst-library-librarian', array( $this, 'page_librarian' ), $icon, 3 );
        add_submenu_page( 'spst-library-librarian', __( 'Dashboard', 'spst-library' ),      __( 'Dashboard', 'spst-library' ),       'spst_issue_books',    'spst-library-librarian',       array( $this, 'page_librarian' ) );
        add_submenu_page( 'spst-library-librarian', __( 'All Books', 'spst-library' ),      __( 'All Books', 'spst-library' ),       'spst_manage_books',   'spst-library-books',           array( $this, 'page_books_list' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Add Book', 'spst-library' ),       __( 'Add Book', 'spst-library' ),        'spst_manage_books',   'spst-library-add-book',        array( $this, 'page_add_book' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Issue Book', 'spst-library' ),     __( 'Issue Book', 'spst-library' ),      'spst_issue_books',    'spst-library-issue',           array( $this, 'page_issue_book' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Return Book', 'spst-library' ),    __( 'Return Book', 'spst-library' ),     'spst_return_books',   'spst-library-return',          array( $this, 'page_return_book' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Issue History', 'spst-library' ),  __( 'Issue History', 'spst-library' ),   'spst_issue_books',    'spst-library-history',         array( $this, 'page_issue_history' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Members', 'spst-library' ),        __( 'Members', 'spst-library' ),         'spst_manage_members', 'spst-library-members',         array( $this, 'page_members_list' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Master Data', 'spst-library' ),    __( 'Master Data', 'spst-library' ),     'spst_manage_books',   'spst-library-master-data',       array( $this, 'page_master_data' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Reports', 'spst-library' ),        __( 'Reports', 'spst-library' ),         'spst_view_reports',   'spst-library-reports',         array( $this, 'page_reports' ) );
        add_submenu_page( 'spst-library-librarian', __( 'Reading Rooms', 'spst-library' ),  __( 'Reading Rooms', 'spst-library' ),   'spst_manage_bookings','spst-library-bookings',        array( $this, 'page_bookings' ) );
    }

    // ── Asst Librarian menu ───────────────────────────────────────────────

    private function register_asst_librarian_menu( string $icon ): void {
        add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'spst_issue_books', 'spst-library-asst-librarian', array( $this, 'page_asst_librarian' ), $icon, 3 );
        add_submenu_page( 'spst-library-asst-librarian', __( 'Dashboard', 'spst-library' ),    __( 'Dashboard', 'spst-library' ),    'spst_issue_books',  'spst-library-asst-librarian', array( $this, 'page_asst_librarian' ) );
        add_submenu_page( 'spst-library-asst-librarian', __( 'Issue Book', 'spst-library' ),   __( 'Issue Book', 'spst-library' ),   'spst_issue_books',  'spst-library-issue',          array( $this, 'page_issue_book' ) );
        add_submenu_page( 'spst-library-asst-librarian', __( 'Return Book', 'spst-library' ),  __( 'Return Book', 'spst-library' ),  'spst_return_books', 'spst-library-return',         array( $this, 'page_return_book' ) );
        add_submenu_page( 'spst-library-asst-librarian', __( 'Members', 'spst-library' ),      __( 'Members', 'spst-library' ),      'spst_manage_members','spst-library-members',        array( $this, 'page_members_list' ) );
        add_submenu_page( 'spst-library-asst-librarian', __( 'Issue History', 'spst-library'), __( 'Issue History', 'spst-library'), 'spst_issue_books',  'spst-library-history',        array( $this, 'page_issue_history' ) );
    }

    // ── Accountant menu ───────────────────────────────────────────────────

    private function register_accountant_menu( string $icon ): void {
        add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'spst_view_payments', 'spst-library-accountant', array( $this, 'page_accountant' ), $icon, 3 );
        add_submenu_page( 'spst-library-accountant', __( 'Dashboard', 'spst-library' ),  __( 'Dashboard', 'spst-library' ),  'spst_view_payments', 'spst-library-accountant',  array( $this, 'page_accountant' ) );
        add_submenu_page( 'spst-library-accountant', __( 'Members', 'spst-library' ),    __( 'Members', 'spst-library' ),    'spst_view_members',  'spst-library-members',     array( $this, 'page_members_list' ) );
        add_submenu_page( 'spst-library-accountant', __( 'Reports', 'spst-library' ),    __( 'Reports', 'spst-library' ),    'spst_export_reports','spst-library-reports',     array( $this, 'page_reports' ) );
    }

    // ── Digital Manager menu ──────────────────────────────────────────────

    private function register_digital_manager_menu( string $icon ): void {
        add_menu_page( __( 'SPST Library', 'spst-library' ), __( 'Library', 'spst-library' ), 'spst_manage_digital', 'spst-library-digital-mgr', array( $this, 'page_digital_manager' ), $icon, 3 );
        add_submenu_page( 'spst-library-digital-mgr', __( 'Dashboard', 'spst-library' ),       __( 'Dashboard', 'spst-library' ),       'spst_manage_digital',      'spst-library-digital-mgr',array( $this, 'page_digital_manager' ) );
        add_submenu_page( 'spst-library-digital-mgr', __( 'Digital Resources', 'spst-library'),__( 'Digital Resources', 'spst-library'),'spst_manage_digital',      'spst-library-digital',    array( $this, 'page_digital_resources' ) );
        add_submenu_page( 'spst-library-digital-mgr', __( 'Analytics', 'spst-library' ),       __( 'Analytics', 'spst-library' ),       'spst_view_analytics',      'spst-library-analytics',  array( $this, 'page_analytics' ) );
    }

    // ── Page renderers ─────────────────────────────────────────────────────

    public function page_super_admin()    { require SPST_LIB_PATH . 'admin/views/dashboard-super-admin.php'; }
    public function page_principal()     { require SPST_LIB_PATH . 'admin/views/dashboard-principal.php'; }
    public function page_director()      { require SPST_LIB_PATH . 'admin/views/dashboard-director.php'; }
    public function page_librarian()     { require SPST_LIB_PATH . 'admin/views/dashboard-librarian.php'; }
    public function page_asst_librarian(){ require SPST_LIB_PATH . 'admin/views/dashboard-asst-librarian.php'; }
    public function page_faculty()       { require SPST_LIB_PATH . 'admin/views/dashboard-faculty.php'; }
    public function page_student()       { require SPST_LIB_PATH . 'admin/views/dashboard-student.php'; }
    public function page_community()     { require SPST_LIB_PATH . 'admin/views/dashboard-community.php'; }
    public function page_guest()         { require SPST_LIB_PATH . 'admin/views/dashboard-guest.php'; }
    public function page_accountant()    { require SPST_LIB_PATH . 'admin/views/dashboard-accountant.php'; }
    public function page_digital_manager(){ require SPST_LIB_PATH . 'admin/views/dashboard-digital-manager.php'; }

    public function page_books_list()    { require SPST_LIB_PATH . 'admin/views/books-manage.php'; }
    public function page_add_book()      { require SPST_LIB_PATH . 'admin/views/books-manage.php'; }
    public function page_issue_book()    { require SPST_LIB_PATH . 'admin/views/issues-manage.php'; }
    public function page_return_book()   { require SPST_LIB_PATH . 'admin/views/issues-manage.php'; }
    public function page_issue_history() { require SPST_LIB_PATH . 'admin/views/issues-manage.php'; }
    public function page_members_list()  { require SPST_LIB_PATH . 'admin/views/members-manage.php'; }
    public function page_add_member()    { require SPST_LIB_PATH . 'admin/views/members-manage.php'; }
    public function page_digital_resources(){ require SPST_LIB_PATH . 'admin/views/dashboard-digital-manager.php'; }
    public function page_reports()       { require SPST_LIB_PATH . 'admin/views/reports.php'; }
    public function page_analytics()     { require SPST_LIB_PATH . 'admin/views/analytics.php'; }
    public function page_bookings()      { require SPST_LIB_PATH . 'admin/views/bookings.php'; }
    public function page_notifications() { require SPST_LIB_PATH . 'admin/views/notifications.php'; }
    public function page_master_data()   { require SPST_LIB_PATH . 'admin/views/master-data.php'; }
    public function page_settings()      { require SPST_LIB_PATH . 'admin/views/settings.php'; }

    /**
     * Enqueue admin CSS and JS only on SPST Library pages.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( string $hook ): void {
        if ( false === strpos( $hook, 'spst-library' ) ) {
            return;
        }

        // Bootstrap 5 CDN.
        wp_enqueue_style( 'bootstrap-5', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css', array(), '5.3.2' );
        // Bootstrap Icons.
        wp_enqueue_style( 'bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css', array(), '1.11.3' );
        // Google Font — Inter.
        wp_enqueue_style( 'google-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap', array(), null );
        // Plugin admin CSS.
        wp_enqueue_style( 'spst-library-admin', SPST_LIB_ASSETS_URL . 'css/spst-admin.css', array( 'bootstrap-5' ), SPST_LIB_VERSION );

        // Chart.js.
        wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true );
        // DataTables.
        wp_enqueue_style( 'datatables', 'https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css', array(), '1.13.7' );
        wp_enqueue_script( 'datatables-js', 'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js', array( 'jquery' ), '1.13.7', true );
        wp_enqueue_script( 'datatables-bs', 'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js', array( 'datatables-js' ), '1.13.7', true );
        // Bootstrap 5 JS.
        wp_enqueue_script( 'bootstrap-5-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', array(), '5.3.2', true );
        // Plugin admin JS.
        wp_enqueue_script( 'spst-library-admin', SPST_LIB_ASSETS_URL . 'js/spst-admin.js', array( 'jquery', 'chartjs', 'datatables-bs' ), SPST_LIB_VERSION, true );

        $settings = get_option( 'spst_library_settings', array() );

        // Localize script data.
        wp_localize_script( 'spst-library-admin', 'SPST_Library', array(
            'ajax_url'   => admin_url( 'admin-ajax.php' ),
            'nonces'     => array(
                'book'      => wp_create_nonce( 'spst_book_nonce' ),
                'issue'     => wp_create_nonce( 'spst_issue_nonce' ),
                'return'    => wp_create_nonce( 'spst_return_nonce' ),
                'fine'      => wp_create_nonce( 'spst_fine_nonce' ),
                'settings'  => wp_create_nonce( 'spst_settings_nonce' ),
                'analytics' => wp_create_nonce( 'spst_analytics_nonce' ),
                'booking'   => wp_create_nonce( 'spst_booking_nonce' ),
                'users'     => wp_create_nonce( 'spst_users_nonce' ),
                'notif'     => wp_create_nonce( 'spst_notif_nonce' ),
                'barcode'   => wp_create_nonce( 'spst_barcode_nonce' ),
            ),
            'dark_mode'  => ! empty( $settings['dark_mode_default'] ),
            'currency'   => '₹',
            'i18n'       => array(
                'confirm_delete' => __( 'Are you sure you want to delete this item?', 'spst-library' ),
                'saved'          => __( 'Saved successfully.', 'spst-library' ),
                'error'          => __( 'An error occurred. Please try again.', 'spst-library' ),
                'loading'        => __( 'Loading...', 'spst-library' ),
            ),
        ) );
    }

    /**
     * Add custom CSS class to admin body for plugin pages.
     *
     * @param string $classes Body classes string.
     * @return string
     */
    public function admin_body_class( string $classes ): string {
        $screen = get_current_screen();
        if ( $screen && false !== strpos( $screen->id, 'spst-library' ) ) {
            $classes .= ' spst-library-page';
            $settings = get_option( 'spst_library_settings', array() );
            if ( ! empty( $settings['dark_mode_default'] ) ) {
                $classes .= ' spst-dark-mode';
            }
        }
        return $classes;
    }
}
