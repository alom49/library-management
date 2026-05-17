<?php
/**
 * Books Manager — business logic layer for book operations.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Books_Manager
 */
class SPST_Books_Manager {

    /** @var SPST_DB_Books */
    private SPST_DB_Books $db;

    public function __construct() {
        $this->db = new SPST_DB_Books();
    }

    /**
     * Add a new book with validation.
     *
     * @param array $data Book data from form submission.
     * @return array { success: bool, message: string, book_id: int|null }
     */
    public function add_book( array $data ): array {
        if ( empty( trim( $data['title'] ?? '' ) ) ) {
            return array( 'success' => false, 'message' => __( 'Book title is required.', 'spst-library' ) );
        }

        if ( empty( $data['total_copies'] ) || $data['total_copies'] < 1 ) {
            $data['total_copies']    = 1;
            $data['available_copies'] = 1;
        } else {
            $data['available_copies'] = $data['total_copies'];
        }

        // Handle author name → ID.
        if ( ! empty( $data['author_name'] ) && empty( $data['author_id'] ) ) {
            $data['author_id'] = $this->db->get_or_create_author( $data['author_name'] );
        }

        // Handle file uploads.
        if ( ! empty( $_FILES['cover_image']['tmp_name'] ) ) {
            $upload = $this->handle_upload( $_FILES['cover_image'], 'image' );
            if ( $upload['success'] ) {
                $data['cover_image'] = $upload['url'];
            }
        }

        $book_id = $this->db->insert_book( $data );

        if ( $book_id ) {
            SPST_Library_Security::log_activity( 'book_added', sprintf( 'Added book: %s (ID: %d)', $data['title'], $book_id ) );
            delete_transient( 'spst_library_stats_cache' );
            return array( 'success' => true, 'message' => __( 'Book added successfully.', 'spst-library' ), 'book_id' => $book_id );
        }

        return array( 'success' => false, 'message' => __( 'Failed to add book. Please try again.', 'spst-library' ) );
    }

    /**
     * Update an existing book.
     *
     * @param int   $book_id Book ID.
     * @param array $data    Updated data.
     * @return array
     */
    public function update_book( int $book_id, array $data ): array {
        if ( ! $this->db->get_book( $book_id ) ) {
            return array( 'success' => false, 'message' => __( 'Book not found.', 'spst-library' ) );
        }

        // Handle new cover upload.
        if ( ! empty( $_FILES['cover_image']['tmp_name'] ) ) {
            $upload = $this->handle_upload( $_FILES['cover_image'], 'image' );
            if ( $upload['success'] ) {
                $data['cover_image'] = $upload['url'];
            }
        }

        $result = $this->db->update_book( $book_id, $data );
        if ( $result ) {
            SPST_Library_Security::log_activity( 'book_updated', 'Updated book ID: ' . $book_id );
            delete_transient( 'spst_library_stats_cache' );
            return array( 'success' => true, 'message' => __( 'Book updated successfully.', 'spst-library' ) );
        }
        return array( 'success' => false, 'message' => __( 'No changes made or update failed.', 'spst-library' ) );
    }

    /**
     * Delete a book (soft-delete: check for active issues first).
     *
     * @param int $book_id Book ID.
     * @return array
     */
    public function delete_book( int $book_id ): array {
        global $wpdb;

        // Prevent deletion if book is currently issued.
        $active = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$wpdb->prefix}spst_issues` WHERE book_id = %d AND status IN ('issued','overdue','renewed')",
            $book_id
        ) ); // phpcs:ignore

        if ( $active ) {
            return array( 'success' => false, 'message' => __( 'Cannot delete a book that is currently issued.', 'spst-library' ) );
        }

        $result = $this->db->delete_book( $book_id );
        if ( $result ) {
            SPST_Library_Security::log_activity( 'book_deleted', 'Deleted book ID: ' . $book_id );
            delete_transient( 'spst_library_stats_cache' );
            return array( 'success' => true, 'message' => __( 'Book deleted successfully.', 'spst-library' ) );
        }
        return array( 'success' => false, 'message' => __( 'Failed to delete book.', 'spst-library' ) );
    }

    /**
     * Search books — used by AJAX live search.
     *
     * @param string $query   Search term.
     * @param array  $filters Additional filters.
     * @return array
     */
    public function search( string $query, array $filters = array() ): array {
        return $this->db->get_books( array_merge( $filters, array(
            'search'   => $query,
            'per_page' => 50,
        ) ) );
    }

    /**
     * Get all categories for select dropdowns.
     *
     * @return array
     */
    public function get_categories(): array {
        return $this->db->get_categories();
    }

    /**
     * Get all authors.
     *
     * @return array
     */
    public function get_authors(): array {
        return $this->db->get_authors();
    }

    /**
     * Get all shelves.
     *
     * @return array
     */
    public function get_shelves(): array {
        return $this->db->get_shelves();
    }

    /**
     * Get a single book.
     *
     * @param int $book_id Book ID.
     * @return object|null
     */
    public function get_book( int $book_id ): ?object {
        return $this->db->get_book( $book_id );
    }

    /**
     * Get book by barcode (for scanner lookup).
     *
     * @param string $barcode Barcode string.
     * @return object|null
     */
    public function get_by_barcode( string $barcode ): ?object {
        return $this->db->get_book_by_barcode( $barcode );
    }

    /**
     * Handle a file upload (cover image or PDF).
     *
     * @param array  $file File array from $_FILES.
     * @param string $type 'image' or 'pdf'.
     * @return array { success: bool, url: string, path: string }
     */
    private function handle_upload( array $file, string $type = 'image' ): array {
        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $allowed_mime = 'image' === $type
            ? array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' )
            : array( 'application/pdf' );

        if ( ! in_array( $file['type'], $allowed_mime, true ) ) {
            return array( 'success' => false, 'message' => __( 'Invalid file type.', 'spst-library' ) );
        }

        $overrides = array( 'test_form' => false );
        $moved     = wp_handle_upload( $file, $overrides );

        if ( isset( $moved['error'] ) ) {
            return array( 'success' => false, 'message' => $moved['error'] );
        }

        return array( 'success' => true, 'url' => $moved['url'], 'path' => $moved['file'] );
    }
}
