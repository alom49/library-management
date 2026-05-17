<?php
/**
 * Librarian Dashboard — full book/issue/return management.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_issue_books' ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied.' ); }

$stats        = SPST_Library_Helpers::get_dashboard_stats();
$recent_issues = spst_library()->issues->get_issues( array( 'per_page' => 8 ) );
$pending_ren  = spst_library()->issues->get_pending_renewals();

$page_title   = 'Librarian Dashboard';
$page_icon    = '📖';
$page_subtitle = 'Manage books, issues, returns and members';
$header_actions = '
  <a href="' . esc_url( admin_url( 'admin.php?page=spst-library-issue' ) ) . '" class="spst-btn spst-btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)">
    <i class="bi bi-arrow-up-right-square"></i> Issue Book
  </a>';
?>
<div class="spst-wrap">
  <div id="spst-toast-container"></div>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <!-- Stats -->
  <div class="spst-stats-grid">
    <div class="spst-stat-card primary">
      <div class="spst-stat-icon"><i class="bi bi-book-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( number_format( $stats['total_books'] ) ); ?></div>
      <div class="spst-stat-label">Total Books</div>
    </div>
    <div class="spst-stat-card warning">
      <div class="spst-stat-icon"><i class="bi bi-arrow-up-right-square-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $stats['issued_books'] ); ?></div>
      <div class="spst-stat-label">Currently Issued</div>
    </div>
    <div class="spst-stat-card danger">
      <div class="spst-stat-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $stats['overdue_books'] ); ?></div>
      <div class="spst-stat-label">Overdue</div>
    </div>
    <div class="spst-stat-card success">
      <div class="spst-stat-icon"><i class="bi bi-check-circle-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $stats['today_returns'] ); ?></div>
      <div class="spst-stat-label">Returned Today</div>
    </div>
    <div class="spst-stat-card info">
      <div class="spst-stat-icon"><i class="bi bi-send-check-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $stats['today_issued'] ); ?></div>
      <div class="spst-stat-label">Issued Today</div>
    </div>
    <div class="spst-stat-card purple">
      <div class="spst-stat-icon"><i class="bi bi-arrow-repeat"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( count( $pending_ren ) ); ?></div>
      <div class="spst-stat-label">Pending Renewals</div>
    </div>
  </div>

  <!-- Quick Actions Row -->
  <div class="spst-card mb-4">
    <div class="spst-card-header">
      <h3 class="spst-card-title"><i class="bi bi-lightning-fill text-warning"></i> Quick Actions</h3>
    </div>
    <div class="spst-card-body">
      <div class="row g-3">
        <div class="col-6 col-md-3">
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-issue' ) ); ?>" class="spst-btn spst-btn-primary w-100 justify-content-center py-3 flex-column" style="height:90px;gap:8px">
            <i class="bi bi-arrow-up-right-square" style="font-size:1.5rem"></i> Issue Book
          </a>
        </div>
        <div class="col-6 col-md-3">
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-return' ) ); ?>" class="spst-btn spst-btn-warning w-100 justify-content-center py-3 flex-column" style="height:90px;gap:8px">
            <i class="bi bi-arrow-return-left" style="font-size:1.5rem"></i> Return Book
          </a>
        </div>
        <div class="col-6 col-md-3">
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-add-book' ) ); ?>" class="spst-btn spst-btn-success w-100 justify-content-center py-3 flex-column" style="height:90px;gap:8px">
            <i class="bi bi-plus-circle" style="font-size:1.5rem"></i> Add Book
          </a>
        </div>
        <div class="col-6 col-md-3">
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-members' ) ); ?>" class="spst-btn spst-btn-outline w-100 justify-content-center py-3 flex-column" style="height:90px;gap:8px">
            <i class="bi bi-person-badge" style="font-size:1.5rem"></i> Members
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Chart + Pending Renewals -->
  <div class="row g-4 mb-4">
    <div class="col-lg-8">
      <div class="spst-card h-100">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-graph-up text-primary"></i> Issue Trend</h3>
        </div>
        <div class="spst-card-body">
          <div class="spst-chart-container"><canvas id="spst-chart-issue-trend"></canvas></div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="spst-card h-100">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-arrow-repeat text-info"></i> Renewal Requests</h3>
        </div>
        <div class="spst-card-body p-0">
          <?php if ( empty( $pending_ren ) ) : ?>
            <div class="spst-empty py-5"><i class="bi bi-check-all"></i><h4>All clear!</h4><p>No pending renewals.</p></div>
          <?php else : ?>
            <?php foreach ( $pending_ren as $r ) : ?>
              <div class="d-flex align-items-start gap-3 px-4 py-3 border-bottom">
                <div class="flex-grow-1">
                  <div class="spst-fw-600" style="font-size:.875rem"><?php echo esc_html( $r->book_title ); ?></div>
                  <div class="spst-text-muted" style="font-size:.75rem"><?php echo esc_html( $r->member_name ); ?></div>
                  <div class="spst-text-muted" style="font-size:.75rem">Current due: <?php echo esc_html( SPST_Library_Helpers::format_date( $r->current_due ) ); ?></div>
                </div>
                <button class="spst-btn spst-btn-sm spst-btn-success spst-approve-renewal" data-id="<?php echo esc_attr( $r->id ); ?>">
                  <i class="bi bi-check"></i>
                </button>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Issues Table -->
  <div class="spst-card">
    <div class="spst-card-header">
      <h3 class="spst-card-title"><i class="bi bi-clock-history text-warning"></i> Recent Issues</h3>
      <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-history' ) ); ?>" class="spst-btn spst-btn-sm spst-btn-outline">View All</a>
    </div>
    <div class="spst-card-body p-0">
      <div class="spst-table-responsive">
        <table class="spst-table">
          <thead><tr><th>#</th><th>Book</th><th>Member</th><th>Issue Date</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if ( empty( $recent_issues['items'] ) ) : ?>
              <tr><td colspan="7" class="text-center py-5 spst-text-muted">No issue records found.</td></tr>
            <?php else : ?>
              <?php foreach ( $recent_issues['items'] as $issue ) : ?>
                <tr>
                  <td class="spst-text-muted"><?php echo esc_html( $issue->id ); ?></td>
                  <td>
                    <div class="spst-fw-600"><?php echo esc_html( mb_strimwidth( $issue->book_title, 0, 35, '…' ) ); ?></div>
                    <div class="spst-text-muted" style="font-size:.75rem"><?php echo esc_html( $issue->barcode ); ?></div>
                  </td>
                  <td><?php echo esc_html( $issue->member_name ); ?></td>
                  <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                  <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                  <td><?php echo SPST_Library_Helpers::issue_status_label( $issue->status ); ?></td>
                  <td>
                    <?php if ( in_array( $issue->status, array( 'issued', 'overdue', 'renewed' ), true ) ) : ?>
                      <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-return&issue_id=' . $issue->id ) ); ?>" class="spst-btn spst-btn-sm spst-btn-warning">
                        <i class="bi bi-arrow-return-left"></i> Return
                      </a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
