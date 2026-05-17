<?php
/** Director Dashboard — financial + strategic analytics. @package SPST_Library */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$stats = SPST_Library_Helpers::get_dashboard_stats();
$revenue = spst_library()->reports->get_revenue_summary();
$page_title = 'Director Dashboard'; $page_icon = '📊'; $page_subtitle = 'Strategic Library Analytics & Financial Reports';
?>
<div class="spst-wrap">
  <?php require __DIR__ . '/partials/header.php'; ?>
  <div class="spst-stats-grid">
    <div class="spst-stat-card primary"><div class="spst-stat-icon"><i class="bi bi-book-fill"></i></div><div class="spst-stat-value"><?php echo esc_html(number_format($stats['total_books']));?></div><div class="spst-stat-label">Total Books</div></div>
    <div class="spst-stat-card success"><div class="spst-stat-icon"><i class="bi bi-cash-stack"></i></div><div class="spst-stat-value">₹<?php echo esc_html(number_format($stats['total_payments'],0));?></div><div class="spst-stat-label">Total Revenue</div></div>
    <div class="spst-stat-card warning"><div class="spst-stat-icon"><i class="bi bi-currency-rupee"></i></div><div class="spst-stat-value">₹<?php echo esc_html(number_format($stats['pending_fines'],0));?></div><div class="spst-stat-label">Pending Fines</div></div>
    <div class="spst-stat-card info"><div class="spst-stat-icon"><i class="bi bi-people-fill"></i></div><div class="spst-stat-value"><?php echo esc_html($stats['total_members']);?></div><div class="spst-stat-label">Active Members</div></div>
  </div>
  <div class="spst-charts-grid">
    <div class="spst-card"><div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-graph-up text-primary"></i> Issue Trend</h3></div><div class="spst-card-body"><div class="spst-chart-container"><canvas id="spst-chart-issue-trend"></canvas></div></div></div>
    <div class="spst-card"><div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-bar-chart-fill text-success"></i> Membership Growth</h3></div><div class="spst-card-body"><div class="spst-chart-container"><canvas id="spst-chart-membership"></canvas></div></div></div>
  </div>
  <div class="spst-card">
    <div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-receipt text-warning"></i> Revenue by Category</h3></div>
    <div class="spst-card-body p-0"><div class="spst-table-responsive">
      <table class="spst-table"><thead><tr><th>Category</th><th>Total Collected</th></tr></thead><tbody>
      <?php foreach($revenue as $r): ?><tr><td class="spst-fw-600 text-capitalize"><?php echo esc_html($r->payment_for);?></td><td>₹<?php echo esc_html(number_format($r->total,2));?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div></div>
  </div>
</div>
