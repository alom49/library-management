<?php
/**
 * Plugin Name:       SPST Smart Library Management System
 * Plugin URI:        https://spst.edu.in/library
 * Description:       A professional, multi-role Smart Library ERP for School of Pharmaceutical Science and Technology. Includes book management, digital library, membership, payments, QR codes, analytics, and 11 role-based dashboards.
 * Version:           1.0.1
 * Author:            SPST Development Team
 * Author URI:        https://spst.edu.in
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       spst-library
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package SPST_Library
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─── Plugin Constants ───────────────────────────────────────────────────────
define( 'SPST_LIB_VERSION',    '1.0.1' );
define( 'SPST_LIB_FILE',       __FILE__ );
define( 'SPST_LIB_PATH',       plugin_dir_path( __FILE__ ) );
define( 'SPST_LIB_URL',        plugin_dir_url( __FILE__ ) );
define( 'SPST_LIB_BASENAME',   plugin_basename( __FILE__ ) );
define( 'SPST_LIB_ASSETS_URL', SPST_LIB_URL . 'assets/' );

// Fine & issue defaults (can be overridden in settings).
define( 'SPST_LIB_FINE_PER_DAY',       2 );   // ₹2 per day
define( 'SPST_LIB_STUDENT_ISSUE_DAYS', 14 );
define( 'SPST_LIB_FACULTY_ISSUE_DAYS', 30 );
define( 'SPST_LIB_BOOK_PREFIX',        'SPST-BK-' );
define( 'SPST_LIB_STUDENT_PREFIX',     'SPST-STU-' );

// ─── Autoloader ─────────────────────────────────────────────────────────────
require_once SPST_LIB_PATH . 'includes/class-autoloader.php';
SPST_Library_Autoloader::register();

// ─── Activation / Deactivation Hooks ────────────────────────────────────────
register_activation_hook( __FILE__, array( 'SPST_Library_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SPST_Library_Deactivator', 'deactivate' ) );

// ─── Bootstrap ──────────────────────────────────────────────────────────────
/**
 * Returns the singleton instance of the main plugin class.
 *
 * @return SPST_Library
 */
function spst_library(): SPST_Library {
    return SPST_Library::instance();
}

// Kick it off.
spst_library();
