<?php
/**
 * Assistant Librarian Dashboard — day-to-day issue/return tasks.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_issue_books' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_issues  = new SPST_DB_Issues();
$db_books   = new SPST_DB_Books();

$today_issues  = $db_issues->get_all_issues( [ 'date_from' => date( 'Y-m-d' ), 'date_to' => date( 'Y-m-d' ) ] );
$overdue_list  = $db_issues->get_overdue_issues( 10 );
$pending_renew = $db_issues->get_pending_renewals( 10 );
$low_stock     = $db_books->get_low_stock_books( 5 );

$page_title    = __( 'Assistant Librarian Dashboard', 'spst-library' );
$page_icon     = 'dashicons-book-alt';
$page_subtitle = __( 'Day-to-day issue & return operations', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-stats-grid">
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-book"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $today_issues ); ?></div>
                <div class="stat-label"><?php esc_html_e( "Today's Issues", 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-red">
            <div class="stat-icon"><span class="dashicons dashicons-clock"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $overdue_list ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Overdue Books', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-update"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $pending_renew ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Pending Renewals', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-archive"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $low_stock ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Low Stock Books', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <!-- Quick Issue Form -->
    <div class="spst-card" style="margin-bottom:1.5rem;">
        <div class="spst-card-header"><h3><?php esc_html_e( 'Quick Issue Book', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <form id="quickIssueForm" class="spst-form-inline">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Member ID / Email', 'spst-library' ); ?></label>
                    <input type="text" id="qIssue_member" name="member_search" class="spst-input js-member-search" placeholder="<?php esc_attr_e( 'Search member...', 'spst-library' ); ?>" autocomplete="off">
                    <input type="hidden" id="qIssue_member_id" name="member_id">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Book / Accession No.', 'spst-library' ); ?></label>
                    <input type="text" id="qIssue_book" name="book_search" class="spst-input js-book-search" placeholder="<?php esc_attr_e( 'Search book...', 'spst-library' ); ?>" autocomplete="off">
                    <input type="hidden" id="qIssue_book_id" name="book_id">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Due Date', 'spst-library' ); ?></label>
                    <input type="date" name="due_date" class="spst-input" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+14 days' ) ) ); ?>">
                </div>
                <button type="submit" class="spst-btn spst-btn-primary"><?php esc_html_e( 'Issue Book', 'spst-library' ); ?></button>
            </form>
        </div>
    </div>

    <div class="spst-grid-2col">
        <!-- Overdue List -->
        <div class="spst-card">
            <div class="spst-card-header"><h3><?php esc_html_e( 'Overdue Books', 'spst-library' ); ?></h3></div>
            <div class="spst-card-body">
                <table class="spst-table">
                    <thead><tr>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Days Late', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $overdue_list as $issue ) :
                        $days = (int) floor( ( time() - strtotime( $issue->due_date ) ) / DAY_IN_SECONDS );
                    ?>
                    <tr>
                        <td><?php echo esc_html( $issue->member_name ?? '—' ); ?></td>
                        <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                        <td><span class="spst-badge badge-danger"><?php echo esc_html( $days ); ?> days</span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pending Renewals -->
        <div class="spst-card">
            <div class="spst-card-header"><h3><?php esc_html_e( 'Pending Renewals', 'spst-library' ); ?></h3></div>
            <div class="spst-card-body">
                <table class="spst-table">
                    <thead><tr>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $pending_renew as $issue ) : ?>
                    <tr>
                        <td><?php echo esc_html( $issue->member_name ?? '—' ); ?></td>
                        <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                        <td>
                            <button class="spst-btn spst-btn-sm spst-btn-primary js-approve-renewal"
                                data-issue-id="<?php echo esc_attr( $issue->id ); ?>">
                                <?php esc_html_e( 'Approve', 'spst-library' ); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
