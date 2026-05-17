<?php
/**
 * Digital Manager — handles business logic for digital resources.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SPST_Digital_Manager {
    private SPST_DB_Digital $db;

    public function __construct() {
        $this->db = new SPST_DB_Digital();
    }

    public function add_resource( array $data ): array {
        $id = $this->db->insert_resource( $data );
        if ( $id ) {
            SPST_Library_Security::log_activity( 'add_digital_resource', "Added resource: {$data['title']}" );
            return array( 'success' => true, 'message' => __( 'Resource added successfully.', 'spst-library' ) );
        }
        return array( 'success' => false, 'message' => __( 'Failed to add resource.', 'spst-library' ) );
    }

    public function delete_resource( int $id ): array {
        global $wpdb;
        $table = $wpdb->prefix . 'spst_digital_resources';
        $resource = $this->db->get_resource( $id );

        if ( ! $resource ) {
            return array( 'success' => false, 'message' => __( 'Resource not found.', 'spst-library' ) );
        }

        $deleted = $wpdb->delete( $table, array( 'id' => $id ) );
        if ( $deleted ) {
            SPST_Library_Security::log_activity( 'delete_digital_resource', "Deleted resource: {$resource->title}" );
            return array( 'success' => true, 'message' => __( 'Resource deleted successfully.', 'spst-library' ) );
        }

        return array( 'success' => false, 'message' => __( 'Failed to delete resource.', 'spst-library' ) );
    }
}
