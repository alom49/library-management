<?php
/**
 * Principal Dashboard — analytics and reports view.
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$stats = SPST_Library_Helpers::get_dashboard_stats();
$popular = spst_library()->analytics->get_popular_books( 8 );
$page_title = 'Principal Dashboard'; $page_icon = '🏛️'; $page_subtitle = 'Institution-Level Library Analytics';
?>
<div class="spst-wrap">
  <?php require __DIR__ . '/partials/header.php'; ?>
  <div class="spst-stats-grid">
    <div class="spst-stat-card primary"><div class="spst-stat-icon"><i class="bi bi-book-fill"></i></div><div class="spst-stat-value"><?php echo esc_html(number_format($stats['total_books']));?></div><div class="spst-stat-label">Total Books</div></div>
    <div class="spst-stat-card success"><div class="spst-stat-icon"><i class="bi bi-people-fill"></i></div><div class="spst-stat-value"><?php echo esc_html($stats['total_members']);?></div><div class="spst-stat-label">Active Members</div></div>
    <div class="spst-stat-card warning"><div class="spst-stat-icon"><i class="bi bi-arrow-up-right-square-fill"></i></div><div class="spst-stat-value"><?php echo esc_html($stats['issued_books']);?></div><div class="spst-stat-label">Books Issued</div></div>
    <div class="spst-stat-card info"><div class="spst-stat-icon"><i class="bi bi-cloud-fill"></i></div><div class="spst-stat-value"><?php echo esc_html($stats['digital_resources']);?></div><div class="spst-stat-label">Digital Resources</div></div>
  </div>
  <div class="spst-charts-grid">
    <div class="spst-card"><div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-graph-up text-primary"></i> Issue Trend (12 Months)</h3></div><div class="spst-card-body"><div class="spst-chart-container"><canvas id="spst-chart-issue-trend"></canvas></div></div></div>
    <div class="spst-card"><div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-pie-chart text-primary"></i> Category Distribution</h3></div><div class="spst-card-body"><div class="spst-chart-container"><canvas id="spst-chart-categories"></canvas></div></div></div>
  </div>
  <div class="spst-card">
    <div class="spst-card-header"><h3 class="spst-card-title"><i class="bi bi-fire text-danger"></i> Most Issued Books</h3></div>
    <div class="spst-card-body p-0"><div class="spst-table-responsive">
      <table class="spst-table"><thead><tr><th>#</th><th>Title</th><th>Total Issues</th></tr></thead><tbody>
      <?php if(empty($popular)): ?><tr><td colspan="3" class="text-center py-4">No data yet.</td></tr>
      <?php else: foreach($popular as $i=>$b): ?>
        <tr><td><?php echo esc_html($i+1);?></td><td class="spst-fw-600"><?php echo esc_html($b->title);?></td><td><span class="spst-badge spst-badge-primary"><?php echo esc_html($b->issue_count);?></span></td></tr>
      <?php endforeach; endif;?>
      </tbody></table>
    </div></div>
  </div>
</div>
