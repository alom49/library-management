<?php
/**
 * Main plugin singleton class.
 *
 * Initialises all sub-systems and wires WordPress hooks.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library
 */
final class SPST_Library {

    /** @var SPST_Library|null Singleton instance. */
    private static ?SPST_Library $instance = null;

    // Sub-system references.
    public SPST_Library_Roles $roles;
    public SPST_Library_Ajax  $ajax;
    public SPST_Library_API   $api;
    public SPST_Library_Admin $admin;

    // Module references.
    public SPST_Books_Manager       $books;
    public SPST_Issue_Manager       $issues;
    public SPST_Notification_Manager $notifications;
    public SPST_Reports_Manager     $reports;
    public SPST_Analytics           $analytics;
    public SPST_Booking_Manager     $bookings;
    public SPST_Library_Shortcodes  $shortcodes;

    /**
     * Private constructor — use SPST_Library::instance().
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Returns the singleton instance.
     *
     * @return SPST_Library
     */
    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Instantiate all sub-systems.
     */
    private function load_dependencies(): void {
        $this->roles         = new SPST_Library_Roles();
        $this->books         = new SPST_Books_Manager();
        $this->issues        = new SPST_Issue_Manager();
        $this->notifications = new SPST_Notification_Manager();
        $this->reports       = new SPST_Reports_Manager();
        $this->analytics     = new SPST_Analytics();
        $this->bookings      = new SPST_Booking_Manager();
        $this->ajax          = new SPST_Library_Ajax();
        $this->api           = new SPST_Library_API();
        $this->shortcodes    = new SPST_Library_Shortcodes();

        if ( is_admin() ) {
            $this->admin = new SPST_Library_Admin();
        }
    }

    /**
     * Register WordPress hooks.
     */
    private function init_hooks(): void {
        add_action( 'init',            array( $this, 'load_textdomain' ) );
        add_action( 'init',            array( $this, 'check_db_version' ) );
        add_action( 'admin_notices',   array( $this, 'admin_notices' ) );
        add_filter( 'plugin_action_links_' . SPST_LIB_BASENAME, array( $this, 'plugin_action_links' ) );

        // Scheduled events for fine calculation and notifications.
        add_action( 'spst_library_daily_cron', array( $this, 'run_daily_tasks' ) );
        if ( ! wp_next_scheduled( 'spst_library_daily_cron' ) ) {
            wp_schedule_event( time(), 'daily', 'spst_library_daily_cron' );
        }
    }

    /**
     * Load plugin textdomain for translations.
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'spst-library',
            false,
            dirname( SPST_LIB_BASENAME ) . '/languages/'
        );
    }

    /**
     * Check if the DB needs upgrading after a plugin update.
     */
    public function check_db_version(): void {
        $installed = get_option( 'spst_library_db_version', '0' );
        if ( version_compare( $installed, SPST_LIB_VERSION, '<' ) ) {
            SPST_Library_Activator::create_tables();
            update_option( 'spst_library_db_version', SPST_LIB_VERSION );
        }
    }

    /**
     * Show admin notices (e.g., activation success).
     */
    public function admin_notices(): void {
        if ( get_transient( 'spst_library_activated' ) ) {
            delete_transient( 'spst_library_activated' );
            echo '<div class="notice notice-success is-dismissible"><p>'
                . esc_html__( 'SPST Smart Library Management System activated successfully! Visit the Library menu to get started.', 'spst-library' )
                . '</p></div>';
        }
    }

    /**
     * Add quick-links to the plugin list table.
     *
     * @param array $links Existing links.
     * @return array
     */
    public function plugin_action_links( array $links ): array {
        $custom = array(
            '<a href="' . esc_url( admin_url( 'admin.php?page=spst-library' ) ) . '">'
                . esc_html__( 'Dashboard', 'spst-library' ) . '</a>',
            '<a href="' . esc_url( admin_url( 'admin.php?page=spst-library-settings' ) ) . '">'
                . esc_html__( 'Settings', 'spst-library' ) . '</a>',
        );
        return array_merge( $custom, $links );
    }

    /**
     * Daily scheduled tasks: calculate fines, send due-date reminders.
     */
    public function run_daily_tasks(): void {
        $this->issues->calculate_overdue_fines();
        $this->notifications->send_due_date_reminders();
        $this->notifications->send_membership_expiry_alerts();
    }

    // Prevent cloning and unserialization.
    private function __clone() {}
    public function __wakeup(): void {
        throw new \Exception( 'Cannot unserialize singleton.' );
    }
}
