<?php
/**
 * Super Admin Dashboard — full control panel with all widgets and charts.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Access denied.', 'spst-library' ) ); }

$stats         = SPST_Library_Helpers::get_dashboard_stats();
$popular_books = spst_library()->analytics->get_popular_books( 5 );
$recent_issues = spst_library()->issues->get_issues( array( 'per_page' => 8 ) );
$pending_ren   = spst_library()->issues->get_pending_renewals();

$page_title    = 'Super Admin Dashboard';
$page_icon     = '🛡️';
$page_subtitle = 'Full Library Control Panel';
$header_actions = '
  <a href="' . esc_url( admin_url( 'admin.php?page=spst-library-add-book' ) ) . '" class="spst-btn spst-btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)">
    <i class="bi bi-plus-lg"></i> Add Book
  </a>';
?>
<div class="spst-wrap">
  <div id="spst-toast-container"></div>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <!-- Stats Grid -->
  <div class="spst-stats-grid">
    <div class="spst-stat-card primary">
      <div class="spst-stat-icon"><i class="bi bi-book-fill"></i></div>
      <div class="spst-stat-value" data-stat="total_books"><?php echo esc_html( number_format( $stats['total_books'] ) ); ?></div>
      <div class="spst-stat-label">Total Books</div>
    </div>
    <div class="spst-stat-card warning">
      <div class="spst-stat-icon"><i class="bi bi-arrow-up-right-square-fill"></i></div>
      <div class="spst-stat-value" data-stat="issued_books"><?php echo esc_html( number_format( $stats['issued_books'] ) ); ?></div>
      <div class="spst-stat-label">Issued Books</div>
    </div>
    <div class="spst-stat-card danger">
      <div class="spst-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <div class="spst-stat-value" data-stat="overdue_books"><?php echo esc_html( number_format( $stats['overdue_books'] ) ); ?></div>
      <div class="spst-stat-label">Overdue Books</div>
    </div>
    <div class="spst-stat-card success">
      <div class="spst-stat-icon"><i class="bi bi-people-fill"></i></div>
      <div class="spst-stat-value" data-stat="total_members"><?php echo esc_html( number_format( $stats['total_members'] ) ); ?></div>
      <div class="spst-stat-label">Active Members</div>
    </div>
    <div class="spst-stat-card orange">
      <div class="spst-stat-icon"><i class="bi bi-currency-rupee"></i></div>
      <div class="spst-stat-value" data-stat="pending_fines">₹<?php echo esc_html( number_format( $stats['pending_fines'], 0 ) ); ?></div>
      <div class="spst-stat-label">Pending Fines</div>
    </div>
    <div class="spst-stat-card teal">
      <div class="spst-stat-icon"><i class="bi bi-cloud-fill"></i></div>
      <div class="spst-stat-value" data-stat="digital_resources"><?php echo esc_html( number_format( $stats['digital_resources'] ) ); ?></div>
      <div class="spst-stat-label">Digital Resources</div>
    </div>
    <div class="spst-stat-card purple">
      <div class="spst-stat-icon"><i class="bi bi-arrow-repeat"></i></div>
      <div class="spst-stat-value" data-stat="pending_renewals"><?php echo esc_html( $stats['pending_renewals'] ); ?></div>
      <div class="spst-stat-label">Pending Renewals</div>
    </div>
    <div class="spst-stat-card info">
      <div class="spst-stat-icon"><i class="bi bi-cash-stack"></i></div>
      <div class="spst-stat-value" data-stat="total_payments">₹<?php echo esc_html( number_format( $stats['total_payments'], 0 ) ); ?></div>
      <div class="spst-stat-label">Total Revenue</div>
    </div>
  </div>

  <!-- Charts -->
  <div class="spst-charts-grid">
    <div class="spst-card">
      <div class="spst-card-header">
        <h3 class="spst-card-title"><i class="bi bi-graph-up text-primary"></i> Book Issue Trend (12 months)</h3>
      </div>
      <div class="spst-card-body">
        <div class="spst-chart-container"><canvas id="spst-chart-issue-trend"></canvas></div>
      </div>
    </div>
    <div class="spst-card">
      <div class="spst-card-header">
        <h3 class="spst-card-title"><i class="bi bi-pie-chart-fill text-primary"></i> Books by Category</h3>
      </div>
      <div class="spst-card-body">
        <div class="spst-chart-container"><canvas id="spst-chart-categories"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Bottom Grid: Recent Issues + Popular Books + Pending Renewals -->
  <div class="row g-4">
    <!-- Recent Issues -->
    <div class="col-xl-7">
      <div class="spst-card">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-clock-history text-warning"></i> Recent Issues</h3>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-history' ) ); ?>" class="spst-btn spst-btn-sm spst-btn-outline">View All</a>
        </div>
        <div class="spst-card-body p-0">
          <div class="spst-table-responsive">
            <table class="spst-table">
              <thead>
                <tr><th>Book</th><th>Member</th><th>Due Date</th><th>Status</th><th>Actions</th></tr>
              </thead>
              <tbody>
                <?php if ( empty( $recent_issues['items'] ) ) : ?>
                  <tr><td colspan="5" class="text-center spst-text-muted py-4">No issues yet.</td></tr>
                <?php else : ?>
                  <?php foreach ( $recent_issues['items'] as $issue ) : ?>
                    <tr>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <?php if ( $issue->cover_image ) : ?>
                            <img src="<?php echo esc_url( $issue->cover_image ); ?>" class="spst-book-cover" alt="">
                          <?php else : ?>
                            <div class="spst-book-cover-placeholder"><i class="bi bi-book"></i></div>
                          <?php endif; ?>
                          <div>
                            <div class="spst-fw-600" style="font-size:.875rem"><?php echo esc_html( $issue->book_title ); ?></div>
                            <div class="spst-text-muted" style="font-size:.75rem"><?php echo esc_html( $issue->barcode ); ?></div>
                          </div>
                        </div>
                      </td>
                      <td>
                        <div class="spst-fw-600"><?php echo esc_html( $issue->member_name ); ?></div>
                        <div class="spst-text-muted" style="font-size:.75rem"><?php echo esc_html( $issue->member_email ); ?></div>
                      </td>
                      <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                      <td><?php echo SPST_Library_Helpers::issue_status_label( $issue->status ); ?></td>
                      <td>
                        <?php if ( in_array( $issue->status, array( 'issued', 'overdue' ), true ) ) : ?>
                          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-return&issue_id=' . $issue->id ) ); ?>" class="spst-btn spst-btn-sm spst-btn-warning">Return</a>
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

    <!-- Popular Books + Pending Renewals -->
    <div class="col-xl-5">
      <div class="spst-card mb-4">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-fire text-danger"></i> Popular Books</h3>
        </div>
        <div class="spst-card-body p-0">
          <?php if ( empty( $popular_books ) ) : ?>
            <div class="spst-empty py-4"><i class="bi bi-bar-chart"></i><p>No data yet.</p></div>
          <?php else : ?>
            <?php foreach ( $popular_books as $i => $pb ) : ?>
              <div class="d-flex align-items-center gap-3 px-4 py-3 <?php echo $i !== count( $popular_books ) - 1 ? 'border-bottom' : ''; ?>">
                <div style="font-size:1.25rem;font-weight:800;color:var(--spst-text-muted);width:24px;text-align:center"><?php echo esc_html( $i + 1 ); ?></div>
                <?php if ( $pb->cover_image ) : ?>
                  <img src="<?php echo esc_url( $pb->cover_image ); ?>" class="spst-book-cover" alt="">
                <?php else : ?>
                  <div class="spst-book-cover-placeholder"><i class="bi bi-book"></i></div>
                <?php endif; ?>
                <div class="flex-grow-1">
                  <div class="spst-fw-600" style="font-size:.875rem"><?php echo esc_html( $pb->title ); ?></div>
                </div>
                <span class="spst-badge spst-badge-primary"><?php echo esc_html( $pb->issue_count ); ?> issues</span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <?php if ( ! empty( $pending_ren ) ) : ?>
      <div class="spst-card">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-arrow-repeat text-info"></i> Pending Renewals</h3>
        </div>
        <div class="spst-card-body p-0">
          <?php foreach ( array_slice( $pending_ren, 0, 4 ) as $r ) : ?>
            <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom justify-content-between">
              <div>
                <div class="spst-fw-600" style="font-size:.875rem"><?php echo esc_html( $r->book_title ); ?></div>
                <div class="spst-text-muted" style="font-size:.75rem"><?php echo esc_html( $r->member_name ); ?> · Due: <?php echo esc_html( SPST_Library_Helpers::format_date( $r->current_due ) ); ?></div>
              </div>
              <button class="spst-btn spst-btn-sm spst-btn-success spst-approve-renewal" data-id="<?php echo esc_attr( $r->id ); ?>">Approve</button>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="spst-card mt-4">
    <div class="spst-card-header">
      <h3 class="spst-card-title"><i class="bi bi-lightning-fill text-warning"></i> Quick Actions</h3>
    </div>
    <div class="spst-card-body">
      <div class="d-flex flex-wrap gap-3">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-add-book' ) ); ?>" class="spst-btn spst-btn-primary"><i class="bi bi-plus-circle"></i> Add Book</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-issue' ) ); ?>" class="spst-btn spst-btn-success"><i class="bi bi-arrow-up-right-square"></i> Issue Book</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-return' ) ); ?>" class="spst-btn spst-btn-warning"><i class="bi bi-arrow-return-left"></i> Return Book</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-members' ) ); ?>" class="spst-btn spst-btn-outline"><i class="bi bi-person-plus"></i> Add Member</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-reports' ) ); ?>" class="spst-btn spst-btn-outline"><i class="bi bi-file-earmark-spreadsheet"></i> Reports</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-settings' ) ); ?>" class="spst-btn spst-btn-outline"><i class="bi bi-gear"></i> Settings</a>
      </div>
    </div>
  </div>
</div>
