<?php
/**
 * Reports & Analytics Page — charts, trends, CSV/PDF exports.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_view_reports' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_reports   = new SPST_DB_Reports();
$analytics    = new SPST_Analytics();

$issue_trend    = $db_reports->get_issue_trend( 12 );
$popular_books  = $analytics->get_popular_books( 10 );
$dept_usage     = $db_reports->get_department_usage();
$fine_trend     = $db_reports->get_fine_collection_trend( 6 );
$revenue        = $db_reports->get_revenue_summary();
$activity_logs  = $db_reports->get_activity_log( 50 );

$page_title    = __( 'Reports & Analytics', 'spst-library' );
$page_icon     = 'dashicons-chart-area';
$page_subtitle = __( 'Trends, statistics and data exports', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Export Buttons -->
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
        <button class="spst-btn spst-btn-outline js-export-csv" data-report="issues">
            <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export Issues CSV', 'spst-library' ); ?>
        </button>
        <button class="spst-btn spst-btn-outline js-export-csv" data-report="fines">
            <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export Fines CSV', 'spst-library' ); ?>
        </button>
        <button class="spst-btn spst-btn-outline js-export-csv" data-report="members">
            <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export Members CSV', 'spst-library' ); ?>
        </button>
        <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
    </div>

    <!-- Summary KPIs -->
    <div class="spst-stats-grid" style="margin-bottom:1.5rem;">
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-book"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( array_sum( array_column( $issue_trend, 'count' ) ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Issues (12 months)', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-money-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( SPST_Library_Helpers::format_currency( $revenue['fine_revenue'] ?? 0 ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Fine Revenue', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-chart-line"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( SPST_Library_Helpers::format_currency( $revenue['membership_revenue'] ?? 0 ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Membership Revenue', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-star-filled"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( $popular_books[0]->title ?? '—' ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Most Issued Book', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="spst-grid-2col" style="margin-bottom:1.5rem;">
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Issue Trend (12 Months)', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <canvas id="issueTrendChart" height="240"></canvas>
            </div>
        </div>
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Fine Collection Trend (6 Months)', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <canvas id="fineTrendChart" height="240"></canvas>
            </div>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="spst-grid-2col" style="margin-bottom:1.5rem;">
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Department-wise Usage', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <canvas id="deptUsageChart" height="240"></canvas>
            </div>
        </div>
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Revenue Breakdown', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <canvas id="revenueBreakdownChart" height="240"></canvas>
            </div>
        </div>
    </div>

    <!-- Popular Books Table -->
    <div class="spst-card" style="margin-bottom:1.5rem;">
        <div class="spst-card-header">
            <h3><?php esc_html_e( 'Most Popular Books', 'spst-library' ); ?></h3>
        </div>
        <div class="spst-card-body">
            <table class="spst-table">
                <thead><tr>
                    <th>#</th>
                    <th><?php esc_html_e( 'Title', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Author', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Times Issued', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Category', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $popular_books as $i => $book ) : ?>
                <tr>
                    <td><?php echo esc_html( $i + 1 ); ?></td>
                    <td><strong><?php echo esc_html( $book->title ); ?></strong></td>
                    <td><?php echo esc_html( $book->author_name ?? '—' ); ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.5rem;">
                            <div style="flex:1;height:8px;background:#e2e8f0;border-radius:99px;overflow:hidden;">
                                <div style="height:100%;width:<?php echo esc_attr( min( 100, ( $book->issue_count / max( 1, $popular_books[0]->issue_count ) ) * 100 ) ); ?>%;background:#6366f1;border-radius:99px;"></div>
                            </div>
                            <strong><?php echo esc_html( $book->issue_count ); ?></strong>
                        </div>
                    </td>
                    <td><span class="spst-badge badge-info"><?php echo esc_html( $book->category_name ?? '—' ); ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Activity Log -->
    <div class="spst-card">
        <div class="spst-card-header">
            <h3><?php esc_html_e( 'Recent Activity Log', 'spst-library' ); ?></h3>
        </div>
        <div class="spst-card-body">
            <table class="spst-table spst-datatable" id="activityLogTable">
                <thead><tr>
                    <th><?php esc_html_e( 'Time', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'User', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Action', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Details', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'IP', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $activity_logs as $log ) :
                    $action_badges = [
                        'issue'    => 'badge-info',
                        'return'   => 'badge-success',
                        'fine'     => 'badge-warning',
                        'delete'   => 'badge-danger',
                        'add'      => 'badge-success',
                        'login'    => 'badge-secondary',
                    ];
                    $badge = $action_badges[ strtolower( $log->action ?? '' ) ] ?? 'badge-secondary';
                ?>
                <tr>
                    <td style="white-space:nowrap;"><?php echo esc_html( SPST_Library_Helpers::format_date( $log->created_at, 'd M Y H:i' ) ); ?></td>
                    <td><?php echo esc_html( $log->user_name ?? '—' ); ?></td>
                    <td><span class="spst-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( ucfirst( $log->action ?? '—' ) ); ?></span></td>
                    <td><?php echo esc_html( $log->details ?? '—' ); ?></td>
                    <td><code style="font-size:.78rem;"><?php echo esc_html( $log->ip_address ?? '—' ); ?></code></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const issueTrend  = <?php echo wp_json_encode( $issue_trend ); ?>;
    const fineTrend   = <?php echo wp_json_encode( $fine_trend ); ?>;
    const deptUsage   = <?php echo wp_json_encode( $dept_usage ); ?>;
    const revenue     = <?php echo wp_json_encode( $revenue ); ?>;

    const palette = ['#6366f1','#8b5cf6','#0ea5e9','#10b981','#f59e0b','#ef4444','#ec4899','#14b8a6'];

    // Issue Trend — line chart
    new Chart(document.getElementById('issueTrendChart'), {
        type: 'line',
        data: {
            labels: issueTrend.map(r => r.month),
            datasets: [{
                label: '<?php esc_html_e( "Issues", "spst-library" ); ?>',
                data: issueTrend.map(r => r.count),
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.12)',
                fill: true,
                tension: 0.4,
                pointRadius: 4
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // Fine Trend — bar chart
    new Chart(document.getElementById('fineTrendChart'), {
        type: 'bar',
        data: {
            labels: fineTrend.map(r => r.month),
            datasets: [{
                label: '<?php esc_html_e( "Fine (₹)", "spst-library" ); ?>',
                data: fineTrend.map(r => r.amount),
                backgroundColor: 'rgba(245,158,11,0.75)',
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // Dept Usage — horizontal bar
    new Chart(document.getElementById('deptUsageChart'), {
        type: 'bar',
        data: {
            labels: deptUsage.map(r => r.department || 'N/A'),
            datasets: [{
                label: '<?php esc_html_e( "Issues", "spst-library" ); ?>',
                data: deptUsage.map(r => r.count),
                backgroundColor: palette,
                borderRadius: 6
            }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });

    // Revenue Doughnut
    new Chart(document.getElementById('revenueBreakdownChart'), {
        type: 'doughnut',
        data: {
            labels: ['<?php esc_html_e( "Fine Revenue", "spst-library" ); ?>', '<?php esc_html_e( "Membership Revenue", "spst-library" ); ?>'],
            datasets: [{ data: [revenue.fine_revenue || 0, revenue.membership_revenue || 0], backgroundColor: ['#f59e0b','#6366f1'], hoverOffset: 6 }]
        },
        options: { responsive: true, cutout: '62%' }
    });

    // CSV Export
    document.querySelectorAll('.js-export-csv').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const nonce = document.getElementById('spst_nonce').value;
            window.location.href = '<?php echo esc_js( admin_url( "admin-ajax.php" ) ); ?>?action=spst_export_csv&report=' + this.dataset.report + '&nonce=' + nonce;
        });
    });
});
</script>
