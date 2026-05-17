<?php
/**
 * Database layer for Books, Authors, Categories, and Shelves.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_DB_Books
 */
class SPST_DB_Books {

    /** @var string Books table. */
    private string $books_table;

    /** @var string Authors table. */
    private string $authors_table;

    /** @var string Categories table. */
    private string $categories_table;

    /** @var string Shelves table. */
    private string $shelves_table;

    public function __construct() {
        global $wpdb;
        $this->books_table      = $wpdb->prefix . 'spst_books';
        $this->authors_table    = $wpdb->prefix . 'spst_book_authors';
        $this->categories_table = $wpdb->prefix . 'spst_book_categories';
        $this->shelves_table    = $wpdb->prefix . 'spst_shelves';
    }

    // ─── BOOKS ──────────────────────────────────────────────────────────────

    /**
     * Get all books with optional filters and pagination.
     *
     * @param array $args Query arguments.
     * @return array { items: array, total: int }
     */
    public function get_books( array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'search'      => '',
            'category_id' => 0,
            'status'      => '',
            'author_id'   => 0,
            'department'  => '',
            'per_page'    => 20,
            'offset'      => 0,
            'orderby'     => 'b.created_at',
            'order'       => 'DESC',
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['search'] ) ) {
            $like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]   = '(b.title LIKE %s OR b.isbn LIKE %s OR b.barcode LIKE %s OR a.name LIKE %s)';
            $params[]  = $like;
            $params[]  = $like;
            $params[]  = $like;
            $params[]  = $like;
        }

        if ( ! empty( $args['category_id'] ) ) {
            $where[]  = 'b.category_id = %d';
            $params[] = $args['category_id'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'b.status = %s';
            $params[] = $args['status'];
        }

        if ( ! empty( $args['author_id'] ) ) {
            $where[]  = 'b.author_id = %d';
            $params[] = $args['author_id'];
        }

        if ( ! empty( $args['department'] ) ) {
            $where[]  = 'b.department LIKE %s';
            $params[] = '%' . $wpdb->esc_like( $args['department'] ) . '%';
        }

        $where_clause = implode( ' AND ', $where );

        // Allowlist for orderby.
        $allowed_orderby = array( 'b.title', 'b.created_at', 'b.available_copies', 'a.name', 'b.year' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'b.created_at';
        $order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

        $sql = "
            SELECT b.*, a.name AS author_name, c.name AS category_name, s.rack_no, s.shelf_no
            FROM `{$this->books_table}` b
            LEFT JOIN `{$this->authors_table}` a ON b.author_id = a.id
            LEFT JOIN `{$this->categories_table}` c ON b.category_id = c.id
            LEFT JOIN `{$this->shelves_table}` s ON b.shelf_id = s.id
            WHERE {$where_clause}
            ORDER BY {$orderby} {$order}
            LIMIT %d OFFSET %d
        ";

        $params[] = $args['per_page'];
        $params[] = $args['offset'];

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $items = empty( $params ) ? $wpdb->get_results( $sql ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

        // Count query.
        $count_sql = "
            SELECT COUNT(*)
            FROM `{$this->books_table}` b
            LEFT JOIN `{$this->authors_table}` a ON b.author_id = a.id
            WHERE {$where_clause}
        ";
        $count_params = array_slice( $params, 0, count( $params ) - 2 ); // Remove LIMIT & OFFSET.
        $total = empty( $count_params )
            ? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore
            : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $count_params ) ); // phpcs:ignore

        return array( 'items' => $items ?: array(), 'total' => $total );
    }

    /**
     * Get a single book by ID.
     *
     * @param int $book_id Book ID.
     * @return object|null
     */
    public function get_book( int $book_id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT b.*, a.name AS author_name, c.name AS category_name, s.rack_no, s.shelf_no
            FROM `{$this->books_table}` b
            LEFT JOIN `{$this->authors_table}` a ON b.author_id = a.id
            LEFT JOIN `{$this->categories_table}` c ON b.category_id = c.id
            LEFT JOIN `{$this->shelves_table}` s ON b.shelf_id = s.id
            WHERE b.id = %d",
            $book_id
        ) );
    }

    /**
     * Get book by barcode.
     *
     * @param string $barcode Barcode string.
     * @return object|null
     */
    public function get_book_by_barcode( string $barcode ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$this->books_table}` WHERE barcode = %s",
            $barcode
        ) );
    }

    /**
     * Insert a new book.
     *
     * @param array $data Book data.
     * @return int|false Inserted book ID or false on failure.
     */
    public function insert_book( array $data ) {
        global $wpdb;

        if ( empty( $data['barcode'] ) ) {
            $data['barcode'] = SPST_Library_Helpers::generate_book_barcode();
        }

        $data['created_by'] = get_current_user_id();
        $data['created_at'] = current_time( 'mysql' );
        $data['updated_at'] = current_time( 'mysql' );

        $result = $wpdb->insert( $this->books_table, $this->sanitize_book_data( $data ) ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Update an existing book.
     *
     * @param int   $book_id Book ID.
     * @param array $data    Updated data.
     * @return bool
     */
    public function update_book( int $book_id, array $data ): bool {
        global $wpdb;
        $data['updated_at'] = current_time( 'mysql' );
        return (bool) $wpdb->update(
            $this->books_table,
            $this->sanitize_book_data( $data ),
            array( 'id' => $book_id ),
            null,
            array( '%d' )
        ); // phpcs:ignore
    }

    /**
     * Delete a book by ID.
     *
     * @param int $book_id Book ID.
     * @return bool
     */
    public function delete_book( int $book_id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( $this->books_table, array( 'id' => $book_id ), array( '%d' ) ); // phpcs:ignore
    }

    /**
     * Decrement available copies when a book is issued.
     *
     * @param int $book_id Book ID.
     */
    public function decrement_available( int $book_id ): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->books_table}` SET available_copies = GREATEST(available_copies - 1, 0) WHERE id = %d",
            $book_id
        ) );
    }

    /**
     * Increment available copies when a book is returned.
     *
     * @param int $book_id Book ID.
     */
    public function increment_available( int $book_id ): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE `{$this->books_table}` SET available_copies = LEAST(available_copies + 1, total_copies) WHERE id = %d",
            $book_id
        ) );
    }

    /**
     * Sanitize book data array for DB insertion.
     *
     * @param array $data Raw data.
     * @return array
     */
    private function sanitize_book_data( array $data ): array {
        $allowed = array(
            'barcode', 'isbn', 'title', 'author_id', 'publisher', 'edition', 'year',
            'category_id', 'department', 'shelf_id', 'total_copies', 'available_copies',
            'price', 'language', 'pages', 'description', 'cover_image', 'pdf_file',
            'status', 'qr_code', 'tags', 'created_by', 'created_at', 'updated_at',
        );
        return array_intersect_key( $data, array_flip( $allowed ) );
    }

    // ─── AUTHORS ─────────────────────────────────────────────────────────────

    /**
     * Get all authors.
     *
     * @return array
     */
    public function get_authors(): array {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM `{$this->authors_table}` ORDER BY name ASC" ) ?: array(); // phpcs:ignore
    }

    /**
     * Insert or get author by name.
     *
     * @param string $name Author name.
     * @return int Author ID.
     */
    public function get_or_create_author( string $name ): int {
        global $wpdb;
        $name = sanitize_text_field( $name );
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM `{$this->authors_table}` WHERE name = %s",
            $name
        ) );
        if ( $existing ) {
            return (int) $existing;
        }
        $wpdb->insert( $this->authors_table, array( 'name' => $name, 'created_at' => current_time( 'mysql' ) ) ); // phpcs:ignore
        return (int) $wpdb->insert_id;
    }

    // ─── CATEGORIES ──────────────────────────────────────────────────────────

    /**
     * Get all categories.
     *
     * @return array
     */
    public function get_categories(): array {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM `{$this->categories_table}` ORDER BY name ASC" ) ?: array(); // phpcs:ignore
    }

    /**
     * Insert a category.
     *
     * @param string $name Category name.
     * @param int    $parent_id Parent category ID.
     * @return int|false
     */
    public function insert_category( string $name, int $parent_id = 0 ) {
        global $wpdb;
        $slug   = sanitize_title( $name );
        $result = $wpdb->insert( $this->categories_table, array(
            'name'       => sanitize_text_field( $name ),
            'slug'       => $slug,
            'parent_id'  => $parent_id,
            'created_at' => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Update a category.
     */
    public function update_category( int $id, string $name, int $parent_id = 0 ): bool {
        global $wpdb;
        $slug   = sanitize_title( $name );
        return (bool) $wpdb->update(
            $this->categories_table,
            array( 'name' => sanitize_text_field( $name ), 'slug' => $slug, 'parent_id' => $parent_id ),
            array( 'id' => $id ),
            array( '%s', '%s', '%d' ),
            array( '%d' )
        ); // phpcs:ignore
    }

    /**
     * Delete a category.
     */
    public function delete_category( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( $this->categories_table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore
    }

    // ─── SHELVES ─────────────────────────────────────────────────────────────

    /**
     * Get all shelves.
     *
     * @return array
     */
    public function get_shelves(): array {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM `{$this->shelves_table}` ORDER BY rack_no, shelf_no" ) ?: array(); // phpcs:ignore
    }

    /**
     * Insert a shelf.
     *
     * @param array $data Shelf data.
     * @return int|false
     */
    public function insert_shelf( array $data ) {
        global $wpdb;
        $result = $wpdb->insert( $this->shelves_table, array(
            'rack_no'    => sanitize_text_field( $data['rack_no'] ?? '' ),
            'shelf_no'   => sanitize_text_field( $data['shelf_no'] ?? '' ),
            'location'   => sanitize_text_field( $data['location'] ?? '' ),
            'capacity'   => absint( $data['capacity'] ?? 100 ),
            'created_at' => current_time( 'mysql' ),
        ) ); // phpcs:ignore
        return $result ? (int) $wpdb->insert_id : false;
    }

    /**
     * Update a shelf.
     */
    public function update_shelf( int $id, array $data ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->shelves_table,
            array(
                'rack_no'  => sanitize_text_field( $data['rack_no'] ?? '' ),
                'shelf_no' => sanitize_text_field( $data['shelf_no'] ?? '' ),
                'location' => sanitize_text_field( $data['location'] ?? '' ),
                'capacity' => absint( $data['capacity'] ?? 100 ),
            ),
            array( 'id' => $id ),
            array( '%s', '%s', '%s', '%d' ),
            array( '%d' )
        ); // phpcs:ignore
    }

    /**
     * Delete a shelf.
     */
    public function delete_shelf( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( $this->shelves_table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore
    }
}
