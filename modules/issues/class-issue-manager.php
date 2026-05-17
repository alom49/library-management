<?php
/**
 * Issue Manager — handles book issue, return, fine calculation, and renewals.
 *
 * @package SPST_Library
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class SPST_Issue_Manager
 */
class SPST_Issue_Manager {

    private SPST_DB_Issues  $db_issues;
    private SPST_DB_Books   $db_books;
    private SPST_DB_Fines   $db_fines;
    private SPST_DB_Members $db_members;

    public function __construct() {
        $this->db_issues  = new SPST_DB_Issues();
        $this->db_books   = new SPST_DB_Books();
        $this->db_fines   = new SPST_DB_Fines();
        $this->db_members = new SPST_DB_Members();
    }

    /**
     * Issue a book to a user.
     *
     * @param int    $book_id  Book ID.
     * @param int    $user_id  User ID.
     * @param string $due_date Due date (Y-m-d). If empty, calculated from settings.
     * @param string $remarks  Optional remarks.
     * @return array { success, message, issue_id }
     */
    public function issue_book( int $book_id, int $user_id, string $due_date = '', string $remarks = '' ): array {
        // 1. Check book exists and is available.
        $book = $this->db_books->get_book( $book_id );
        if ( ! $book ) {
            return array( 'success' => false, 'message' => __( 'Book not found.', 'spst-library' ) );
        }
        if ( $book->available_copies < 1 ) {
            return array( 'success' => false, 'message' => __( 'No copies of this book are currently available.', 'spst-library' ) );
        }

        // 2. Check if user already has this book.
        if ( $this->db_issues->get_active_issue( $user_id, $book_id ) ) {
            return array( 'success' => false, 'message' => __( 'This user already has this book issued.', 'spst-library' ) );
        }

        // 3. Check user's pending fines.
        $pending_fine = $this->db_fines->get_user_total_pending_fine( $user_id );
        $settings     = get_option( 'spst_library_settings', array() );
        if ( $pending_fine > 0 && ! empty( $settings['block_issue_on_fine'] ) ) {
            return array( 'success' => false, 'message' => sprintf( __( 'User has a pending fine of %s. Please clear it before issuing new books.', 'spst-library' ), SPST_Library_Helpers::format_currency( $pending_fine ) ) );
        }

        // 4. Check issue limit from membership plan.
        $membership  = $this->db_members->get_user_membership( $user_id );
        $max_books   = $membership ? (int) $membership->max_books : 3;
        $active_count = $this->db_issues->count_user_active_issues( $user_id );
        if ( $active_count >= $max_books ) {
            return array( 'success' => false, 'message' => sprintf( __( 'User has reached the maximum book limit of %d.', 'spst-library' ), $max_books ) );
        }

        // 5. Calculate due date.
        if ( empty( $due_date ) ) {
            $user_obj   = get_user_by( 'id', $user_id );
            $is_faculty = in_array( 'spst_faculty', (array) $user_obj->roles, true );
            $days       = $is_faculty
                ? (int) ( $settings['faculty_issue_days'] ?? SPST_LIB_FACULTY_ISSUE_DAYS )
                : (int) ( $settings['student_issue_days'] ?? SPST_LIB_STUDENT_ISSUE_DAYS );
            $due_date   = date( 'Y-m-d', strtotime( "+{$days} days" ) );
        }

        // 6. Insert issue record and decrement copies.
        $issue_id = $this->db_issues->insert_issue( array(
            'book_id'    => $book_id,
            'user_id'    => $user_id,
            'issued_by'  => get_current_user_id(),
            'issue_date' => current_time( 'Y-m-d' ),
            'due_date'   => $due_date,
            'remarks'    => $remarks,
        ) );

        if ( ! $issue_id ) {
            return array( 'success' => false, 'message' => __( 'Failed to issue book. Please try again.', 'spst-library' ) );
        }

        $this->db_books->decrement_available( $book_id );
        delete_transient( 'spst_library_stats_cache' );

        // 7. Log and queue notification.
        SPST_Library_Security::log_activity( 'book_issued', sprintf( 'Issued book "%s" (ID: %d) to user %d. Due: %s', $book->title, $book_id, $user_id, $due_date ) );

        $user = get_user_by( 'id', $user_id );
        $this->queue_issue_notification( $user, $book, $due_date );

        return array( 'success' => true, 'message' => __( 'Book issued successfully.', 'spst-library' ), 'issue_id' => $issue_id );
    }

    /**
     * Return a book.
     *
     * @param int    $issue_id   Issue ID.
     * @param string $condition  Book condition ('good','damaged','lost').
     * @param bool   $collect_fine Whether to collect fine now.
     * @param string $payment_method Payment method if collecting fine.
     * @return array { success, message, fine_amount }
     */
    public function return_book( int $issue_id, string $condition = 'good', bool $collect_fine = false, string $payment_method = 'cash' ): array {
        $issue = $this->db_issues->get_issue( $issue_id );
        if ( ! $issue ) {
            return array( 'success' => false, 'message' => __( 'Issue record not found.', 'spst-library' ) );
        }

        if ( 'returned' === $issue->status ) {
            return array( 'success' => false, 'message' => __( 'This book has already been returned.', 'spst-library' ) );
        }

        $return_date  = current_time( 'Y-m-d' );
        $overdue_days = SPST_Library_Helpers::calculate_overdue_days( $issue->due_date );
        $fine_amount  = 0.0;
        $fine_id      = null;

        // Calculate fine if overdue.
        if ( $overdue_days > 0 ) {
            $rate       = (float) SPST_Library_Helpers::get_setting( 'fine_per_day', SPST_LIB_FINE_PER_DAY );
            $fine_amount = SPST_Library_Helpers::calculate_fine( $overdue_days, $rate );
            $fine_id     = $this->db_fines->upsert_fine( $issue_id, $issue->user_id, $issue->book_id, $overdue_days, $rate );

            if ( $collect_fine && $fine_id ) {
                $this->db_fines->mark_fine_paid( $fine_id, $fine_amount, $payment_method );
            }
        }

        // If book is damaged or lost, update book status.
        if ( in_array( $condition, array( 'damaged', 'lost' ), true ) ) {
            $this->db_books->update_book( $issue->book_id, array( 'status' => $condition ) );
        } else {
            $this->db_books->increment_available( $issue->book_id );
        }

        // Update issue record.
        $this->db_issues->mark_returned( $issue_id, $return_date, $condition );

        // Insert return record.
        $this->db_issues->insert_return( array(
            'issue_id'       => $issue_id,
            'book_id'        => $issue->book_id,
            'user_id'        => $issue->user_id,
            'returned_by'    => get_current_user_id(),
            'return_date'    => $return_date,
            'condition'      => $condition,
            'fine_collected' => $collect_fine ? $fine_amount : 0.0,
        ) );

        delete_transient( 'spst_library_stats_cache' );
        SPST_Library_Security::log_activity( 'book_returned', sprintf( 'Returned book ID %d for user %d. Fine: ₹%.2f', $issue->book_id, $issue->user_id, $fine_amount ) );

        return array(
            'success'      => true,
            'message'      => __( 'Book returned successfully.', 'spst-library' ),
            'fine_amount'  => $fine_amount,
            'overdue_days' => $overdue_days,
            'fine_id'      => $fine_id,
        );
    }

    /**
     * Calculate and update fines for all overdue issues. Called by daily cron.
     */
    public function calculate_overdue_fines(): void {
        $this->db_issues->mark_overdue();

        $overdue = $this->db_issues->get_overdue_issues();
        $rate    = (float) SPST_Library_Helpers::get_setting( 'fine_per_day', SPST_LIB_FINE_PER_DAY );

        foreach ( $overdue as $issue ) {
            $days = SPST_Library_Helpers::calculate_overdue_days( $issue->due_date );
            if ( $days > 0 ) {
                $this->db_fines->upsert_fine(
                    $issue->id,
                    $issue->user_id,
                    $issue->book_id,
                    $days,
                    $rate
                );
            }
        }
    }

    /**
     * Get issues list.
     *
     * @param array $args Query args.
     * @return array
     */
    public function get_issues( array $args = array() ): array {
        return $this->db_issues->get_issues( $args );
    }

    /**
     * Get pending renewal requests.
     *
     * @return array
     */
    public function get_pending_renewals(): array {
        return $this->db_issues->get_pending_renewals();
    }

    /**
     * Approve a renewal request.
     *
     * @param int $renewal_id Renewal ID.
     * @param int $extra_days Extra days from current due date.
     * @return array
     */
    public function approve_renewal( int $renewal_id, int $extra_days = 14 ): array {
        $new_due = date( 'Y-m-d', strtotime( "+{$extra_days} days" ) );
        $result  = $this->db_issues->approve_renewal( $renewal_id, $new_due );
        if ( $result ) {
            SPST_Library_Security::log_activity( 'renewal_approved', "Renewal #{$renewal_id} approved. New due: {$new_due}" );
            return array( 'success' => true, 'message' => __( 'Renewal approved.', 'spst-library' ), 'new_due_date' => $new_due );
        }
        return array( 'success' => false, 'message' => __( 'Failed to approve renewal.', 'spst-library' ) );
    }

    /**
     * Queue an email notification for book issue.
     *
     * @param WP_User $user     User.
     * @param object  $book     Book.
     * @param string  $due_date Due date.
     */
    private function queue_issue_notification( $user, $book, string $due_date ): void {
        if ( ! $user || ! $user->exists() ) return;
        $settings = get_option( 'spst_library_settings', array() );
        if ( empty( $settings['email_notifications'] ) ) return;

        $db_notif = new SPST_DB_Notifications();
        $db_notif->queue(
            $user->ID,
            'email',
            __( 'Book Issued — SPST Library', 'spst-library' ),
            sprintf(
                __( 'Dear %s,<br><br>The book <strong>"%s"</strong> has been issued to you.<br><strong>Due Date:</strong> %s<br><br>Please return the book on time to avoid fines.<br><br>SPST Library Team', 'spst-library' ),
                esc_html( $user->display_name ),
                esc_html( $book->title ),
                SPST_Library_Helpers::format_date( $due_date )
            )
        );
    }
}
