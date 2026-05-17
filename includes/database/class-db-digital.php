<?php
/**
 * Database layer for Digital Resources and Download Logs.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_DB_Digital {
    private string $resources_table;
    private string $logs_table;

    public function __construct() {
        global $wpdb;
        $this->resources_table = $wpdb->prefix . 'spst_digital_resources';
        $this->logs_table      = $wpdb->prefix . 'spst_download_logs';
    }

    public function get_resources( array $args = array() ): array {
        global $wpdb;
        $defaults = array( 'type' => '', 'access_level' => '', 'search' => '', 'per_page' => 20, 'offset' => 0 );
        $args   = wp_parse_args( $args, $defaults );
        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['type'] ) )         { $where[] = 'type = %s'; $params[] = $args['type']; }
        if ( ! empty( $args['access_level'] ) ) { $where[] = 'access_level = %s'; $params[] = $args['access_level']; }
        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[] = '(title LIKE %s OR author LIKE %s)';
            $params[] = $like; $params[] = $like;
        }

        $w   = implode( ' AND ', $where );
        $sql = "SELECT * FROM `{$this->resources_table}` WHERE {$w} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $args['per_page'];
        $params[] = $args['offset'];
        $items    = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore
        $count_params = array_slice( $params, 0, -2 );
        $count_sql = "SELECT COUNT(*) FROM `{$this->resources_table}` WHERE {$w}";
        $total = (int) ( $count_params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $count_params ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore
        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    public function get_resource( int $id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$this->resources_table}` WHERE id = %d", $id ) );
    }

    public function insert_resource( array $data ): int|false {
        global $wpdb;
        $wpdb->insert( $this->resources_table, array(
            'title'        => sanitize_text_field( $data['title'] ),
            'type'         => sanitize_text_field( $data['type'] ?? 'pdf' ),
            'author'       => sanitize_text_field( $data['author'] ?? '' ),
            'category_id'  => absint( $data['category_id'] ?? 0 ) ?: null,
            'department'   => sanitize_text_field( $data['department'] ?? '' ),
            'file_path'    => sanitize_text_field( $data['file_path'] ),
            'file_size'    => absint( $data['file_size'] ?? 0 ),
            'thumbnail'    => sanitize_text_field( $data['thumbnail'] ?? '' ),
            'description'  => sanitize_textarea_field( $data['description'] ?? '' ),
            'access_level' => sanitize_text_field( $data['access_level'] ?? 'student' ),
            'allow_download' => absint( $data['allow_download'] ?? 0 ),
            'watermark'    => absint( $data['watermark'] ?? 1 ),
            'uploaded_by'  => get_current_user_id(),
            'created_at'   => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $wpdb->insert_id ? (int) $wpdb->insert_id : false;
    }

    public function log_access( int $resource_id, int $user_id, string $action = 'view' ): void {
        global $wpdb;
        $wpdb->insert( $this->logs_table, array(
            'resource_id' => $resource_id,
            'user_id'     => $user_id,
            'action'      => in_array( $action, array( 'view', 'download' ), true ) ? $action : 'view',
            'ip_address'  => SPST_Library_Security::get_client_ip(),
            'accessed_at' => current_time( 'mysql' ),
        ) ); // phpcs:ignore

        $col = 'download' === $action ? 'download_count' : 'view_count';
        $wpdb->query( $wpdb->prepare( "UPDATE `{$this->resources_table}` SET {$col} = {$col} + 1 WHERE id = %d", $resource_id ) ); // phpcs:ignore
    }

    public function get_download_stats( int $resource_id ): array {
        global $wpdb;
        $views     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$this->logs_table}` WHERE resource_id = %d AND action = 'view'", $resource_id ) );
        $downloads = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$this->logs_table}` WHERE resource_id = %d AND action = 'download'", $resource_id ) );
        return compact( 'views', 'downloads' );
    }
}
