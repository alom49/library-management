<?php
/**
 * REST API endpoints for SPST Library (mobile app integration).
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Library_API {
    private string $namespace = 'spst-library/v1';

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes(): void {
        // Books.
        register_rest_route( $this->namespace, '/books', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_books' ),
            'permission_callback' => array( $this, 'is_authenticated' ),
        ) );
        register_rest_route( $this->namespace, '/books/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_book' ),
            'permission_callback' => array( $this, 'is_authenticated' ),
        ) );
        register_rest_route( $this->namespace, '/books/barcode/(?P<barcode>[a-zA-Z0-9\-]+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_book_by_barcode' ),
            'permission_callback' => array( $this, 'is_librarian' ),
        ) );

        // Issues.
        register_rest_route( $this->namespace, '/issues', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_issues' ),
            'permission_callback' => array( $this, 'is_authenticated' ),
        ) );
        register_rest_route( $this->namespace, '/issues/issue', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'issue_book' ),
            'permission_callback' => array( $this, 'is_librarian' ),
        ) );
        register_rest_route( $this->namespace, '/issues/return', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'return_book' ),
            'permission_callback' => array( $this, 'is_librarian' ),
        ) );

        // User-specific.
        register_rest_route( $this->namespace, '/me/issues', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_my_issues' ),
            'permission_callback' => array( $this, 'is_authenticated' ),
        ) );
        register_rest_route( $this->namespace, '/me/fines', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_my_fines' ),
            'permission_callback' => array( $this, 'is_authenticated' ),
        ) );

        // Stats.
        register_rest_route( $this->namespace, '/stats', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_stats' ),
            'permission_callback' => array( $this, 'is_librarian' ),
        ) );
    }

    public function get_books( WP_REST_Request $req ): WP_REST_Response {
        $manager = new SPST_Books_Manager();
        $result  = $manager->search(
            sanitize_text_field( $req->get_param( 'search' ) ?? '' ),
            array( 'per_page' => min( (int) ( $req->get_param( 'per_page' ) ?? 20 ), 100 ) )
        );
        return new WP_REST_Response( $result, 200 );
    }

    public function get_book( WP_REST_Request $req ): WP_REST_Response {
        $manager = new SPST_Books_Manager();
        $book    = $manager->get_book( (int) $req['id'] );
        return $book
            ? new WP_REST_Response( $book, 200 )
            : new WP_REST_Response( array( 'message' => 'Not found' ), 404 );
    }

    public function get_book_by_barcode( WP_REST_Request $req ): WP_REST_Response {
        $manager = new SPST_Books_Manager();
        $book    = $manager->get_by_barcode( sanitize_text_field( $req['barcode'] ) );
        return $book
            ? new WP_REST_Response( $book, 200 )
            : new WP_REST_Response( array( 'message' => 'Not found' ), 404 );
    }

    public function get_issues( WP_REST_Request $req ): WP_REST_Response {
        $user_id = get_current_user_id();
        $is_lib  = current_user_can( 'spst_issue_books' ) || current_user_can( 'manage_options' );
        $db      = new SPST_DB_Issues();
        $args    = $is_lib ? array() : array( 'user_id' => $user_id );
        return new WP_REST_Response( $db->get_issues( $args ), 200 );
    }

    public function issue_book( WP_REST_Request $req ): WP_REST_Response {
        $manager = spst_library()->issues;
        $result  = $manager->issue_book(
            (int) $req->get_param( 'book_id' ),
            (int) $req->get_param( 'user_id' ),
            sanitize_text_field( $req->get_param( 'due_date' ) ?? '' )
        );
        return new WP_REST_Response( $result, $result['success'] ? 200 : 400 );
    }

    public function return_book( WP_REST_Request $req ): WP_REST_Response {
        $manager = spst_library()->issues;
        $result  = $manager->return_book(
            (int) $req->get_param( 'issue_id' ),
            sanitize_text_field( $req->get_param( 'condition' ) ?? 'good' )
        );
        return new WP_REST_Response( $result, $result['success'] ? 200 : 400 );
    }

    public function get_my_issues( WP_REST_Request $req ): WP_REST_Response {
        $db = new SPST_DB_Issues();
        return new WP_REST_Response( $db->get_issues( array( 'user_id' => get_current_user_id() ) ), 200 );
    }

    public function get_my_fines( WP_REST_Request $req ): WP_REST_Response {
        $db = new SPST_DB_Fines();
        return new WP_REST_Response( $db->get_fines( array( 'user_id' => get_current_user_id(), 'status' => 'pending' ) ), 200 );
    }

    public function get_stats(): WP_REST_Response {
        return new WP_REST_Response( SPST_Library_Helpers::get_dashboard_stats(), 200 );
    }

    public function is_authenticated(): bool {
        return is_user_logged_in();
    }

    public function is_librarian(): bool {
        return current_user_can( 'spst_issue_books' ) || current_user_can( 'manage_options' );
    }
}
