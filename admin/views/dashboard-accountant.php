<?php
/**
 * Accountant Dashboard — fine collection, revenue, membership payments.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_fines' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_reports      = new SPST_DB_Reports();
$db_fines        = new SPST_DB_Fines();
$revenue         = $db_reports->get_revenue_summary();
$fine_trend      = $db_reports->get_fine_collection_trend( 6 );
$pending         = $db_fines->get_pending_fines();
$recent_payments = $db_fines->get_recent_payments( 10 );
$total_collected = array_sum( array_column( $fine_trend, 'amount' ) );
$total_pending   = array_sum( array_column( $pending, 'balance' ) );

$page_title    = __( 'Accountant Dashboard', 'spst-library' );
$page_icon     = 'dashicons-chart-bar';
$page_subtitle = __( 'Fine collections & revenue overview', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-stats-grid">
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo SPST_Library_Helpers::format_currency( $total_collected ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Fines Collected (6M)', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-warning"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo SPST_Library_Helpers::format_currency( $total_pending ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Pending Fines', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-groups"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $pending ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Members with Dues', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-chart-line"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo SPST_Library_Helpers::format_currency( $revenue['membership_revenue'] ?? 0 ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Membership Revenue', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <div class="spst-grid-2col">
        <div class="spst-card">
            <div class="spst-card-header"><h3><?php esc_html_e( 'Monthly Fine Collection', 'spst-library' ); ?></h3></div>
            <div class="spst-card-body"><canvas id="fineCollectionChart" height="260"></canvas></div>
        </div>
        <div class="spst-card">
            <div class="spst-card-header"><h3><?php esc_html_e( 'Revenue Breakdown', 'spst-library' ); ?></h3></div>
            <div class="spst-card-body"><canvas id="revenueChart" height="260"></canvas></div>
        </div>
    </div>

    <div class="spst-card" style="margin-top:1.5rem;">
        <div class="spst-card-header"><h3><?php esc_html_e( 'Pending Fines', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <table class="spst-table spst-datatable" id="pendingFinesTable">
                <thead><tr>
                    <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Total Fine', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Paid', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Balance', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Action', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $pending as $fine ) : ?>
                <tr>
                    <td><?php echo esc_html( $fine->member_name ?? '—' ); ?></td>
                    <td><?php echo esc_html( $fine->book_title ?? '—' ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->amount ) ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->paid_amount ) ); ?></td>
                    <td><strong><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->balance ) ); ?></strong></td>
                    <td>
                        <button class="spst-btn spst-btn-sm spst-btn-success js-collect-fine"
                            data-fine-id="<?php echo esc_attr( $fine->id ); ?>"
                            data-balance="<?php echo esc_attr( $fine->balance ); ?>">
                            <?php esc_html_e( 'Collect', 'spst-library' ); ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="spst-card" style="margin-top:1.5rem;">
        <div class="spst-card-header"><h3><?php esc_html_e( 'Recent Payments', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <table class="spst-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Amount', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Method', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $recent_payments as $p ) : ?>
                <tr>
                    <td><?php echo esc_html( $p->member_name ?? '—' ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $p->amount ) ); ?></td>
                    <td><span class="spst-badge badge-info"><?php echo esc_html( $p->payment_method ?? 'cash' ); ?></span></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_date( $p->created_at ) ); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fineData = <?php echo wp_json_encode( $fine_trend ); ?>;
    const revenueData = <?php echo wp_json_encode( $revenue ); ?>;
    new Chart(document.getElementById('fineCollectionChart'), {
        type: 'bar',
        data: { labels: fineData.map(r => r.month), datasets: [{ label: 'Fine (₹)', data: fineData.map(r => r.amount), backgroundColor: 'rgba(99,102,241,0.7)', borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
    new Chart(document.getElementById('revenueChart'), {
        type: 'doughnut',
        data: { labels: ['Fines', 'Memberships'], datasets: [{ data: [revenueData.fine_revenue || 0, revenueData.membership_revenue || 0], backgroundColor: ['#f59e0b', '#6366f1'] }] },
        options: { responsive: true, cutout: '65%' }
    });
});
</script>
