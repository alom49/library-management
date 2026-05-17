<?php
/**
 * Database layer for generating reports and analytics data.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_DB_Reports {

    public function get_issue_trend( int $months = 12 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE_FORMAT(created_at, '%%Y-%%m') AS month, COUNT(*) AS total
             FROM `{$wpdb->prefix}spst_issues`
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d MONTH)
             GROUP BY month ORDER BY month ASC",
            $months
        ) ) ?: array(); // phpcs:ignore
    }

    public function get_fine_collection_trend( int $months = 6 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE_FORMAT(paid_at, '%%Y-%%m') AS month, SUM(amount_paid) AS amount
             FROM `{$wpdb->prefix}spst_fine_payments`
             WHERE paid_at >= DATE_SUB(NOW(), INTERVAL %d MONTH)
             GROUP BY month ORDER BY month ASC",
            $months
        ) ) ?: array(); // phpcs:ignore
    }

    public function get_popular_books( int $limit = 10 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT b.id, b.title, b.cover_image, COUNT(i.id) AS issue_count
             FROM `{$wpdb->prefix}spst_issues` i
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON i.book_id = b.id
             GROUP BY i.book_id ORDER BY issue_count DESC LIMIT %d",
            $limit
        ) ) ?: array(); // phpcs:ignore
    }

    public function get_department_usage(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT b.department, COUNT(i.id) AS issue_count
             FROM `{$wpdb->prefix}spst_issues` i
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON i.book_id = b.id
             WHERE b.department IS NOT NULL AND b.department != ''
             GROUP BY b.department ORDER BY issue_count DESC"
        ) ?: array(); // phpcs:ignore
    }

    public function get_fine_collection_report( string $from, string $to ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE(paid_at) AS date, SUM(amount_paid) AS total
             FROM `{$wpdb->prefix}spst_fine_payments`
             WHERE paid_at BETWEEN %s AND %s
             GROUP BY date ORDER BY date ASC",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) ) ?: array(); // phpcs:ignore
    }

    public function get_membership_growth( int $months = 12 ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE_FORMAT(created_at, '%%Y-%%m') AS month, COUNT(*) AS total
             FROM `{$wpdb->prefix}spst_memberships`
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d MONTH)
             GROUP BY month ORDER BY month ASC",
            $months
        ) ) ?: array(); // phpcs:ignore
    }

    public function get_category_distribution(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT c.name, COUNT(b.id) AS book_count
             FROM `{$wpdb->prefix}spst_book_categories` c
             LEFT JOIN `{$wpdb->prefix}spst_books` b ON b.category_id = c.id
             GROUP BY c.id ORDER BY book_count DESC"
        ) ?: array(); // phpcs:ignore
    }

    public function get_revenue_summary( string $from = '', string $to = '' ): array {
        global $wpdb;
        $where  = "WHERE status = 'success'";
        $params = array();
        if ( $from && $to ) {
            $where  .= ' AND paid_at BETWEEN %s AND %s';
            $params  = array( $from . ' 00:00:00', $to . ' 23:59:59' );
        }
        $sql = "SELECT payment_for, SUM(amount) AS total FROM `{$wpdb->prefix}spst_payments` {$where} GROUP BY payment_for";
        return ( $params
            ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) // phpcs:ignore
            : $wpdb->get_results( $sql ) // phpcs:ignore
        ) ?: array();
    }

    public function get_activity_log( int $limit = 100, int $user_id = 0 ): array {
        global $wpdb;
        $where = $user_id ? $wpdb->prepare( "WHERE l.user_id = %d", $user_id ) : '';
        return $wpdb->get_results(
            "SELECT l.*, u.display_name FROM `{$wpdb->prefix}spst_activity_logs` l
             LEFT JOIN `{$wpdb->users}` u ON l.user_id = u.ID
             {$where} ORDER BY l.created_at DESC LIMIT {$limit}"
        ) ?: array(); // phpcs:ignore
    }
}
