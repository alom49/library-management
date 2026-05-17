<?php
/**
 * Issues Management Page — issue books, process returns, view all transactions.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_issue_books' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_issues = new SPST_DB_Issues();
$db_fines  = new SPST_DB_Fines();

$issues_data  = $db_issues->get_issues( [ 'per_page' => 200 ] );
$all_issues   = $issues_data['items'];
$overdue      = $db_issues->get_overdue_issues();

$page_title    = __( 'Issue & Return Management', 'spst-library' );
$page_icon     = 'dashicons-clipboard';
$page_subtitle = __( 'Issue books to members, process returns, manage renewals', 'spst-library' );
$header_actions = '<button class="spst-btn spst-btn-primary" id="openIssueModal"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html__( 'Issue Book', 'spst-library' ) . '</button>';
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Tabs -->
    <div class="spst-tabs" style="margin-bottom:1.5rem;">
        <button class="spst-tab active" data-tab="all"><?php esc_html_e( 'All Transactions', 'spst-library' ); ?></button>
        <button class="spst-tab" data-tab="overdue"><?php esc_html_e( 'Overdue', 'spst-library' ); ?> <span class="spst-badge badge-danger" style="margin-left:.3rem;"><?php echo count( $overdue ); ?></span></button>
        <button class="spst-tab" data-tab="issue"><?php esc_html_e( 'Issue Book', 'spst-library' ); ?></button>
    </div>

    <!-- All Transactions Tab -->
    <div class="spst-tab-content active" id="tab-all">
        <div class="spst-card">
            <div class="spst-card-body">
                <table class="spst-table spst-datatable" id="issuesTable">
                    <thead><tr>
                        <th><?php esc_html_e( '#', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Return Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Fine', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $all_issues as $issue ) :
                        $status_map = [
                            'issued'   => 'badge-info',
                            'returned' => 'badge-success',
                            'overdue'  => 'badge-danger',
                            'renewed'  => 'badge-warning',
                            'lost'     => 'badge-secondary',
                        ];
                        $badge = $status_map[ $issue->status ] ?? 'badge-secondary';
                    ?>
                    <tr>
                        <td><?php echo esc_html( $issue->id ); ?></td>
                        <td><?php echo esc_html( $issue->member_name ?? '—' ); ?></td>
                        <td>
                            <strong><?php echo esc_html( $issue->title ?? '—' ); ?></strong>
                            <?php if ( $issue->accession_no ) : ?><br><small style="color:#94a3b8;"><?php echo esc_html( $issue->accession_no ); ?></small><?php endif; ?>
                        </td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                        <td><?php echo esc_html( $issue->return_date ? SPST_Library_Helpers::format_date( $issue->return_date ) : '—' ); ?></td>
                        <td>
                            <?php
                            $fine_amount = SPST_Library_Helpers::calculate_fine( $issue->due_date, $issue->return_date );
                            echo esc_html( $fine_amount > 0 ? SPST_Library_Helpers::format_currency( $fine_amount ) : '—' );
                            ?>
                        </td>
                        <td><span class="spst-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( ucfirst( $issue->status ) ); ?></span></td>
                        <td style="white-space:nowrap;">
                            <?php if ( $issue->status === 'issued' || $issue->status === 'overdue' ) : ?>
                            <button class="spst-btn spst-btn-sm spst-btn-success js-return-book" data-issue-id="<?php echo esc_attr( $issue->id ); ?>"><?php esc_html_e( 'Return', 'spst-library' ); ?></button>
                            <button class="spst-btn spst-btn-sm spst-btn-outline js-renew-book" data-issue-id="<?php echo esc_attr( $issue->id ); ?>"><?php esc_html_e( 'Renew', 'spst-library' ); ?></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Overdue Tab -->
    <div class="spst-tab-content" id="tab-overdue" style="display:none;">
        <div class="spst-card">
            <div class="spst-card-body">
                <?php if ( empty( $overdue ) ) : ?>
                <p class="spst-empty"><?php esc_html_e( 'No overdue books. 🎉', 'spst-library' ); ?></p>
                <?php else : ?>
                <table class="spst-table spst-datatable">
                    <thead><tr>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Days Late', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Fine', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $overdue as $issue ) :
                        $days_late  = (int) floor( ( time() - strtotime( $issue->due_date ) ) / DAY_IN_SECONDS );
                        $fine_total = SPST_Library_Helpers::calculate_fine( $issue->due_date );
                    ?>
                    <tr>
                        <td><?php echo esc_html( $issue->member_name ?? '—' ); ?></td>
                        <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                        <td><span class="spst-badge badge-danger"><?php echo esc_html( $days_late ); ?> days</span></td>
                        <td><strong><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine_total ) ); ?></strong></td>
                        <td>
                            <button class="spst-btn spst-btn-sm spst-btn-success js-return-book" data-issue-id="<?php echo esc_attr( $issue->id ); ?>"><?php esc_html_e( 'Return', 'spst-library' ); ?></button>
                            <button class="spst-btn spst-btn-sm spst-btn-warning js-send-reminder" data-issue-id="<?php echo esc_attr( $issue->id ); ?>" data-user-id="<?php echo esc_attr( $issue->user_id ); ?>"><?php esc_html_e( 'Remind', 'spst-library' ); ?></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Issue Book Tab -->
    <div class="spst-tab-content" id="tab-issue" style="display:none;">
        <div class="spst-card">
            <div class="spst-card-body">
                <form id="issueBookForm" class="spst-form-grid">
                    <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                    <input type="hidden" name="action" value="spst_issue_book">
                    <div class="spst-form-group" style="position:relative;">
                        <label><?php esc_html_e( 'Member *', 'spst-library' ); ?></label>
                        <input type="text" id="issueMemberSearch" name="member_search" class="spst-input js-member-search" placeholder="<?php esc_attr_e( 'Search by name, ID, or email...', 'spst-library' ); ?>" autocomplete="off" required>
                        <input type="hidden" name="user_id" id="issueMemberId">
                        <div class="spst-autocomplete" id="memberAutocomplete"></div>
                    </div>
                    <div class="spst-form-group" style="position:relative;">
                        <label><?php esc_html_e( 'Book *', 'spst-library' ); ?></label>
                        <input type="text" id="issueBookSearch" name="book_search" class="spst-input js-book-search" placeholder="<?php esc_attr_e( 'Search by title, ISBN, or accession no...', 'spst-library' ); ?>" autocomplete="off" required>
                        <input type="hidden" name="book_id" id="issueBookId">
                        <div class="spst-autocomplete" id="bookAutocomplete"></div>
                    </div>
                    <div class="spst-form-group">
                        <label><?php esc_html_e( 'Issue Date *', 'spst-library' ); ?></label>
                        <input type="date" name="issue_date" class="spst-input" value="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>" required>
                    </div>
                    <div class="spst-form-group">
                        <label><?php esc_html_e( 'Due Date *', 'spst-library' ); ?></label>
                        <input type="date" name="due_date" class="spst-input" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+14 days' ) ) ); ?>" required>
                    </div>
                    <div class="spst-form-group">
                        <label><?php esc_html_e( 'Remarks', 'spst-library' ); ?></label>
                        <input type="text" name="notes" class="spst-input" placeholder="<?php esc_attr_e( 'Optional notes...', 'spst-library' ); ?>">
                    </div>
                    <!-- Member info preview -->
                    <div id="memberPreviewBox" class="spst-form-group" style="display:none;grid-column:1/-1;">
                        <div class="spst-card" style="background:var(--color-bg-secondary);border-radius:8px;padding:1rem;">
                            <strong><?php esc_html_e( 'Member Info:', 'spst-library' ); ?></strong>
                            <div id="memberPreviewContent"></div>
                        </div>
                    </div>
                    <div style="grid-column:1/-1;display:flex;gap:1rem;">
                        <button type="submit" class="spst-btn spst-btn-primary" style="min-width:180px;"><?php esc_html_e( 'Issue Book', 'spst-library' ); ?></button>
                        <button type="reset" class="spst-btn spst-btn-outline"><?php esc_html_e( 'Clear', 'spst-library' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tab switching
    document.querySelectorAll('.spst-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.spst-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.spst-tab-content').forEach(c => c.style.display = 'none');
            this.classList.add('active');
            document.getElementById('tab-' + this.dataset.tab).style.display = 'block';
        });
    });
    document.getElementById('openIssueModal')?.addEventListener('click', function () {
        document.querySelectorAll('.spst-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.spst-tab-content').forEach(c => c.style.display = 'none');
        document.querySelector('[data-tab="issue"]').classList.add('active');
        document.getElementById('tab-issue').style.display = 'block';
    });
});
</script>
