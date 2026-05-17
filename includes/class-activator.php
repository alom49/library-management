<?php
/**
 * Plugin activation handler.
 *
 * Creates all 22 custom database tables, inserts default options,
 * seeds default membership plans, and registers custom user roles.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Library_Activator
 */
class SPST_Library_Activator {

    /**
     * Run on plugin activation.
     */
    public static function activate(): void {
        self::create_tables();
        self::insert_default_options();
        self::seed_default_plans();
        self::seed_default_reading_rooms();
        SPST_Library_Roles::register_roles();
        flush_rewrite_rules();
        set_transient( 'spst_library_activated', true, 30 );
        update_option( 'spst_library_db_version', SPST_LIB_VERSION );
    }

    /**
     * Create all custom database tables.
     */
    public static function create_tables(): void {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // ── Book Categories ──────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_book_categories` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name`        VARCHAR(200) NOT NULL,
            `slug`        VARCHAR(200) NOT NULL,
            `parent_id`   BIGINT(20) UNSIGNED DEFAULT 0,
            `description` TEXT DEFAULT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `slug` (`slug`)
        ) {$charset_collate};" );

        // ── Shelves / Rack locations ─────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_shelves` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `rack_no`     VARCHAR(50) NOT NULL,
            `shelf_no`    VARCHAR(50) NOT NULL,
            `location`    VARCHAR(200) DEFAULT NULL,
            `capacity`    INT UNSIGNED DEFAULT 100,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) {$charset_collate};" );

        // ── Book Authors ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_book_authors` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name`        VARCHAR(300) NOT NULL,
            `email`       VARCHAR(200) DEFAULT NULL,
            `bio`         TEXT DEFAULT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) {$charset_collate};" );

        // ── Books (master catalog) ───────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_books` (
            `id`             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `barcode`        VARCHAR(100) NOT NULL,
            `isbn`           VARCHAR(30) DEFAULT NULL,
            `title`          VARCHAR(500) NOT NULL,
            `author_id`      BIGINT(20) UNSIGNED DEFAULT NULL,
            `publisher`      VARCHAR(300) DEFAULT NULL,
            `edition`        VARCHAR(100) DEFAULT NULL,
            `year`           YEAR DEFAULT NULL,
            `category_id`    BIGINT(20) UNSIGNED DEFAULT NULL,
            `department`     VARCHAR(200) DEFAULT NULL,
            `shelf_id`       BIGINT(20) UNSIGNED DEFAULT NULL,
            `total_copies`   INT UNSIGNED NOT NULL DEFAULT 1,
            `available_copies` INT UNSIGNED NOT NULL DEFAULT 1,
            `price`          DECIMAL(10,2) DEFAULT 0.00,
            `language`       VARCHAR(100) DEFAULT 'English',
            `pages`          INT UNSIGNED DEFAULT NULL,
            `description`    TEXT DEFAULT NULL,
            `cover_image`    VARCHAR(500) DEFAULT NULL,
            `pdf_file`       VARCHAR(500) DEFAULT NULL,
            `status`         ENUM('active','lost','damaged','withdrawn') NOT NULL DEFAULT 'active',
            `qr_code`        VARCHAR(500) DEFAULT NULL,
            `tags`           TEXT DEFAULT NULL,
            `created_by`     BIGINT(20) UNSIGNED DEFAULT NULL,
            `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `barcode` (`barcode`),
            KEY `isbn` (`isbn`),
            KEY `category_id` (`category_id`),
            KEY `author_id` (`author_id`),
            KEY `status` (`status`)
        ) {$charset_collate};" );

        // ── Book Issues ──────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_issues` (
            `id`           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `book_id`      BIGINT(20) UNSIGNED NOT NULL,
            `user_id`      BIGINT(20) UNSIGNED NOT NULL,
            `issued_by`    BIGINT(20) UNSIGNED NOT NULL,
            `issue_date`   DATE NOT NULL,
            `due_date`     DATE NOT NULL,
            `return_date`  DATE DEFAULT NULL,
            `status`       ENUM('issued','returned','overdue','lost','renewed') NOT NULL DEFAULT 'issued',
            `fine_amount`  DECIMAL(10,2) DEFAULT 0.00,
            `fine_paid`    TINYINT(1) DEFAULT 0,
            `remarks`      TEXT DEFAULT NULL,
            `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `book_id` (`book_id`),
            KEY `user_id` (`user_id`),
            KEY `status` (`status`),
            KEY `due_date` (`due_date`)
        ) {$charset_collate};" );

        // ── Book Returns ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_returns` (
            `id`           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `issue_id`     BIGINT(20) UNSIGNED NOT NULL,
            `book_id`      BIGINT(20) UNSIGNED NOT NULL,
            `user_id`      BIGINT(20) UNSIGNED NOT NULL,
            `returned_by`  BIGINT(20) UNSIGNED NOT NULL,
            `return_date`  DATE NOT NULL,
            `condition`    ENUM('good','damaged','lost') NOT NULL DEFAULT 'good',
            `fine_collected` DECIMAL(10,2) DEFAULT 0.00,
            `remarks`      TEXT DEFAULT NULL,
            `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `issue_id` (`issue_id`),
            KEY `book_id` (`book_id`)
        ) {$charset_collate};" );

        // ── Renewals ─────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_renewals` (
            `id`           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `issue_id`     BIGINT(20) UNSIGNED NOT NULL,
            `user_id`      BIGINT(20) UNSIGNED NOT NULL,
            `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `approved_at`  DATETIME DEFAULT NULL,
            `approved_by`  BIGINT(20) UNSIGNED DEFAULT NULL,
            `new_due_date` DATE DEFAULT NULL,
            `status`       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            PRIMARY KEY (`id`),
            KEY `issue_id` (`issue_id`)
        ) {$charset_collate};" );

        // ── Fines ────────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_fines` (
            `id`           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `issue_id`     BIGINT(20) UNSIGNED NOT NULL,
            `user_id`      BIGINT(20) UNSIGNED NOT NULL,
            `book_id`      BIGINT(20) UNSIGNED NOT NULL,
            `overdue_days` INT UNSIGNED NOT NULL DEFAULT 0,
            `rate_per_day` DECIMAL(10,2) NOT NULL DEFAULT 2.00,
            `amount`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `status`       ENUM('pending','paid','waived') NOT NULL DEFAULT 'pending',
            `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `issue_id` (`issue_id`),
            KEY `status` (`status`)
        ) {$charset_collate};" );

        // ── Fine Payments ────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_fine_payments` (
            `id`             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `fine_id`        BIGINT(20) UNSIGNED NOT NULL,
            `user_id`        BIGINT(20) UNSIGNED NOT NULL,
            `amount_paid`    DECIMAL(10,2) NOT NULL,
            `payment_method` VARCHAR(100) DEFAULT 'cash',
            `transaction_id` VARCHAR(200) DEFAULT NULL,
            `collected_by`   BIGINT(20) UNSIGNED DEFAULT NULL,
            `paid_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `fine_id` (`fine_id`)
        ) {$charset_collate};" );

        // ── Membership Plans ─────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_member_plans` (
            `id`            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name`          VARCHAR(200) NOT NULL,
            `type`          ENUM('student','faculty','public','researcher') NOT NULL DEFAULT 'public',
            `duration_days` INT UNSIGNED NOT NULL DEFAULT 365,
            `price`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `max_books`     INT UNSIGNED NOT NULL DEFAULT 3,
            `features`      TEXT DEFAULT NULL,
            `is_active`     TINYINT(1) DEFAULT 1,
            `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) {$charset_collate};" );

        // ── Memberships ──────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_memberships` (
            `id`             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`        BIGINT(20) UNSIGNED NOT NULL,
            `plan_id`        BIGINT(20) UNSIGNED NOT NULL,
            `member_card_no` VARCHAR(100) NOT NULL,
            `start_date`     DATE NOT NULL,
            `expiry_date`    DATE NOT NULL,
            `status`         ENUM('active','expired','suspended','pending') NOT NULL DEFAULT 'pending',
            `id_doc_type`    VARCHAR(100) DEFAULT NULL,
            `id_doc_path`    VARCHAR(500) DEFAULT NULL,
            `approved_by`    BIGINT(20) UNSIGNED DEFAULT NULL,
            `approved_at`    DATETIME DEFAULT NULL,
            `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `status` (`status`),
            KEY `expiry_date` (`expiry_date`)
        ) {$charset_collate};" );

        // ── Digital Resources ─────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_digital_resources` (
            `id`              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `title`           VARCHAR(500) NOT NULL,
            `type`            ENUM('ebook','pdf','research_paper','video','notes','audiobook') NOT NULL DEFAULT 'pdf',
            `author`          VARCHAR(300) DEFAULT NULL,
            `category_id`     BIGINT(20) UNSIGNED DEFAULT NULL,
            `department`      VARCHAR(200) DEFAULT NULL,
            `file_path`       VARCHAR(500) NOT NULL,
            `file_size`       BIGINT UNSIGNED DEFAULT 0,
            `thumbnail`       VARCHAR(500) DEFAULT NULL,
            `description`     TEXT DEFAULT NULL,
            `access_level`    ENUM('all','student','faculty','community','admin') NOT NULL DEFAULT 'student',
            `allow_download`  TINYINT(1) DEFAULT 0,
            `watermark`       TINYINT(1) DEFAULT 1,
            `download_count`  BIGINT UNSIGNED DEFAULT 0,
            `view_count`      BIGINT UNSIGNED DEFAULT 0,
            `uploaded_by`     BIGINT(20) UNSIGNED DEFAULT NULL,
            `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `type` (`type`),
            KEY `access_level` (`access_level`)
        ) {$charset_collate};" );

        // ── Download Logs ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_download_logs` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `resource_id` BIGINT(20) UNSIGNED NOT NULL,
            `user_id`     BIGINT(20) UNSIGNED NOT NULL,
            `action`      ENUM('view','download') NOT NULL DEFAULT 'view',
            `ip_address`  VARCHAR(45) DEFAULT NULL,
            `accessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `resource_id` (`resource_id`),
            KEY `user_id` (`user_id`)
        ) {$charset_collate};" );

        // ── Notifications ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_notifications` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`     BIGINT(20) UNSIGNED DEFAULT NULL,
            `type`        ENUM('email','sms','whatsapp','in_app') NOT NULL DEFAULT 'in_app',
            `subject`     VARCHAR(300) DEFAULT NULL,
            `message`     TEXT NOT NULL,
            `status`      ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
            `scheduled_at` DATETIME DEFAULT NULL,
            `sent_at`     DATETIME DEFAULT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `status` (`status`)
        ) {$charset_collate};" );

        // ── Notification Logs ─────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_notification_logs` (
            `id`              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `notification_id` BIGINT(20) UNSIGNED NOT NULL,
            `user_id`         BIGINT(20) UNSIGNED DEFAULT NULL,
            `recipient`       VARCHAR(300) DEFAULT NULL,
            `response`        TEXT DEFAULT NULL,
            `sent_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `notification_id` (`notification_id`)
        ) {$charset_collate};" );

        // ── Reading Rooms ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_reading_room` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name`        VARCHAR(200) NOT NULL,
            `capacity`    INT UNSIGNED NOT NULL DEFAULT 20,
            `location`    VARCHAR(300) DEFAULT NULL,
            `amenities`   TEXT DEFAULT NULL,
            `is_active`   TINYINT(1) DEFAULT 1,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) {$charset_collate};" );

        // ── Reading Room Bookings ─────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_bookings` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_id`     BIGINT(20) UNSIGNED NOT NULL,
            `user_id`     BIGINT(20) UNSIGNED NOT NULL,
            `booking_date` DATE NOT NULL,
            `start_time`  TIME NOT NULL,
            `end_time`    TIME NOT NULL,
            `seat_no`     INT UNSIGNED DEFAULT NULL,
            `purpose`     VARCHAR(300) DEFAULT NULL,
            `status`      ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `room_id` (`room_id`),
            KEY `user_id` (`user_id`),
            KEY `booking_date` (`booking_date`)
        ) {$charset_collate};" );

        // ── Activity Logs ─────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_activity_logs` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`     BIGINT(20) UNSIGNED NOT NULL,
            `action`      VARCHAR(200) NOT NULL,
            `description` TEXT DEFAULT NULL,
            `ip_address`  VARCHAR(45) DEFAULT NULL,
            `user_agent`  VARCHAR(500) DEFAULT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `action` (`action`),
            KEY `created_at` (`created_at`)
        ) {$charset_collate};" );

        // ── Payments ──────────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_payments` (
            `id`              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`         BIGINT(20) UNSIGNED NOT NULL,
            `payment_for`     ENUM('membership','fine','donation','other') NOT NULL DEFAULT 'membership',
            `reference_id`    BIGINT(20) UNSIGNED DEFAULT NULL,
            `amount`          DECIMAL(10,2) NOT NULL,
            `currency`        VARCHAR(5) NOT NULL DEFAULT 'INR',
            `gateway`         VARCHAR(100) DEFAULT 'cash',
            `transaction_id`  VARCHAR(300) DEFAULT NULL,
            `gateway_response` TEXT DEFAULT NULL,
            `status`          ENUM('pending','success','failed','refunded') NOT NULL DEFAULT 'pending',
            `paid_at`         DATETIME DEFAULT NULL,
            `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `status` (`status`)
        ) {$charset_collate};" );

        // ── Book Reviews ──────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_book_reviews` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `book_id`     BIGINT(20) UNSIGNED NOT NULL,
            `user_id`     BIGINT(20) UNSIGNED NOT NULL,
            `rating`      TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `review`      TEXT DEFAULT NULL,
            `status`      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `book_id` (`book_id`),
            UNIQUE KEY `user_book` (`user_id`, `book_id`)
        ) {$charset_collate};" );

        // ── Reading History ───────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_reading_history` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`     BIGINT(20) UNSIGNED NOT NULL,
            `book_id`     BIGINT(20) UNSIGNED NOT NULL,
            `issue_id`    BIGINT(20) UNSIGNED DEFAULT NULL,
            `read_date`   DATE NOT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `book_id` (`book_id`)
        ) {$charset_collate};" );

        // ── Library Events ────────────────────────────────────────────────
        dbDelta( "CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}spst_events` (
            `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `title`       VARCHAR(300) NOT NULL,
            `description` TEXT DEFAULT NULL,
            `event_date`  DATE NOT NULL,
            `start_time`  TIME DEFAULT NULL,
            `end_time`    TIME DEFAULT NULL,
            `venue`       VARCHAR(300) DEFAULT NULL,
            `organizer`   VARCHAR(200) DEFAULT NULL,
            `image`       VARCHAR(500) DEFAULT NULL,
            `is_public`   TINYINT(1) DEFAULT 1,
            `created_by`  BIGINT(20) UNSIGNED DEFAULT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `event_date` (`event_date`)
        ) {$charset_collate};" );
    }

    /**
     * Insert default plugin options.
     */
    private static function insert_default_options(): void {
        $defaults = array(
            'fine_per_day'         => SPST_LIB_FINE_PER_DAY,
            'student_issue_days'   => SPST_LIB_STUDENT_ISSUE_DAYS,
            'faculty_issue_days'   => SPST_LIB_FACULTY_ISSUE_DAYS,
            'book_prefix'          => SPST_LIB_BOOK_PREFIX,
            'student_card_prefix'  => SPST_LIB_STUDENT_PREFIX,
            'library_name'         => 'SPST Smart Library',
            'library_email'        => get_option( 'admin_email' ),
            'max_renewals'         => 2,
            'reservation_days'     => 3,
            'email_notifications'  => 1,
            'sms_notifications'    => 0,
            'whatsapp_notifications' => 0,
            'razorpay_enabled'     => 0,
            'razorpay_key_id'      => '',
            'razorpay_key_secret'  => '',
            'dark_mode_default'    => 0,
        );

        add_option( 'spst_library_settings', $defaults );
    }

    /**
     * Seed default membership plans.
     */
    private static function seed_default_plans(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'spst_member_plans';

        // Don't reseed if plans already exist.
        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table`" ) > 0 ) {
            return;
        }

        $plans = array(
            array(
                'name'          => 'Student Annual',
                'type'          => 'student',
                'duration_days' => 365,
                'price'         => 200.00,
                'max_books'     => 3,
                'features'      => 'Physical books, eBooks, Reading room',
                'is_active'     => 1,
            ),
            array(
                'name'          => 'Faculty Annual',
                'type'          => 'faculty',
                'duration_days' => 365,
                'price'         => 0.00,
                'max_books'     => 5,
                'features'      => 'Physical books, eBooks, Research papers, Priority shelf',
                'is_active'     => 1,
            ),
            array(
                'name'          => 'Public Member Monthly',
                'type'          => 'public',
                'duration_days' => 30,
                'price'         => 150.00,
                'max_books'     => 2,
                'features'      => 'Physical books, eBooks, Reading room',
                'is_active'     => 1,
            ),
            array(
                'name'          => 'Public Member Annual',
                'type'          => 'public',
                'duration_days' => 365,
                'price'         => 1200.00,
                'max_books'     => 2,
                'features'      => 'Physical books, eBooks, Reading room, Digital library',
                'is_active'     => 1,
            ),
            array(
                'name'          => 'Researcher Plan',
                'type'          => 'researcher',
                'duration_days' => 180,
                'price'         => 500.00,
                'max_books'     => 4,
                'features'      => 'Physical books, eBooks, Research papers, Remote access',
                'is_active'     => 1,
            ),
        );

        foreach ( $plans as $plan ) {
            $wpdb->insert( $table, $plan ); // phpcs:ignore
        }
    }

    /**
     * Seed default reading rooms.
     */
    private static function seed_default_reading_rooms(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'spst_reading_room';

        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table`" ) > 0 ) {
            return;
        }

        $rooms = array(
            array( 'name' => 'Main Reading Hall', 'capacity' => 50, 'location' => 'Ground Floor', 'amenities' => 'AC, WiFi, Power outlets', 'is_active' => 1 ),
            array( 'name' => 'Digital Study Room',  'capacity' => 20, 'location' => 'First Floor',  'amenities' => 'AC, WiFi, Computers, Projector', 'is_active' => 1 ),
            array( 'name' => 'Research Lab',        'capacity' => 15, 'location' => 'Second Floor', 'amenities' => 'AC, WiFi, Whiteboards', 'is_active' => 1 ),
        );

        foreach ( $rooms as $room ) {
            $wpdb->insert( $table, $room ); // phpcs:ignore
        }
    }
}
