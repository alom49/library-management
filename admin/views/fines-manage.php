<?php
/**
 * Fines Management Page — view, collect, and waive fines.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_fines' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_fines        = new SPST_DB_Fines();
$pending_fines   = $db_fines->get_pending_fines();
$recent_payments = $db_fines->get_recent_payments( 50 );
$total_pending   = array_sum( array_column( $pending_fines, 'balance' ) );
$total_collected = array_sum( array_column( $recent_payments, 'amount' ) );

$page_title    = __( 'Fines Management', 'spst-library' );
$page_icon     = 'dashicons-money-alt';
$page_subtitle = __( 'Collect fines, waive dues, view payment history', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Stats -->
    <div class="spst-stats-grid" style="margin-bottom:1.5rem;">
        <div class="spst-stat-card accent-red">
            <div class="stat-icon"><span class="dashicons dashicons-warning"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( SPST_Library_Helpers::format_currency( $total_pending ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Total Pending Fines', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( SPST_Library_Helpers::format_currency( $total_collected ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Collected (Recent)', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-groups"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $pending_fines ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Members with Dues', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-backup"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $recent_payments ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Recent Payments', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="spst-tabs" style="margin-bottom:1.5rem;">
        <button class="spst-tab active" data-tab="pending"><?php esc_html_e( 'Pending Fines', 'spst-library' ); ?></button>
        <button class="spst-tab" data-tab="history"><?php esc_html_e( 'Payment History', 'spst-library' ); ?></button>
    </div>

    <!-- Pending Fines Tab -->
    <div class="spst-tab-content active" id="tab-pending">
        <div class="spst-card">
            <div class="spst-card-body">
                <?php if ( empty( $pending_fines ) ) : ?>
                <p class="spst-empty"><?php esc_html_e( 'No pending fines. 🎉', 'spst-library' ); ?></p>
                <?php else : ?>
                <table class="spst-table spst-datatable" id="pendingFinesTable">
                    <thead><tr>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Total Fine', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Paid', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Balance', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $pending_fines as $fine ) : ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html( $fine->member_name ?? '—' ); ?></strong>
                            <br><small style="color:#64748b;"><?php echo esc_html( $fine->member_email ?? '' ); ?></small>
                        </td>
                        <td><?php echo esc_html( $fine->book_title ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $fine->issue_date ?? '' ) ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $fine->due_date ?? '' ) ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->amount ) ); ?></td>
                        <td class="text-success"><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->paid_amount ) ); ?></td>
                        <td><strong class="text-danger"><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->balance ) ); ?></strong></td>
                        <td style="white-space:nowrap;">
                            <button class="spst-btn spst-btn-sm spst-btn-success js-collect-fine"
                                data-fine-id="<?php echo esc_attr( $fine->id ); ?>"
                                data-member="<?php echo esc_attr( $fine->member_name ?? '' ); ?>"
                                data-balance="<?php echo esc_attr( $fine->balance ); ?>">
                                <?php esc_html_e( 'Collect', 'spst-library' ); ?>
                            </button>
                            <button class="spst-btn spst-btn-sm spst-btn-outline js-waive-fine"
                                data-fine-id="<?php echo esc_attr( $fine->id ); ?>">
                                <?php esc_html_e( 'Waive', 'spst-library' ); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Payment History Tab -->
    <div class="spst-tab-content" id="tab-history" style="display:none;">
        <div class="spst-card">
            <div class="spst-card-body">
                <table class="spst-table spst-datatable" id="paymentHistoryTable">
                    <thead><tr>
                        <th><?php esc_html_e( 'Member', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Amount Paid', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Payment Method', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Collected By', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Receipt No.', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $recent_payments as $p ) : ?>
                    <tr>
                        <td><?php echo esc_html( $p->member_name ?? '—' ); ?></td>
                        <td><strong><?php echo esc_html( SPST_Library_Helpers::format_currency( $p->amount ) ); ?></strong></td>
                        <td><span class="spst-badge badge-info"><?php echo esc_html( ucfirst( $p->payment_method ?? 'cash' ) ); ?></span></td>
                        <td><?php echo esc_html( $p->collected_by_name ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $p->created_at ) ); ?></td>
                        <td><code><?php echo esc_html( $p->receipt_no ?? '—' ); ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Collect Fine Modal -->
<div class="spst-modal" id="collectFineModal" style="display:none;">
    <div class="spst-modal-overlay"></div>
    <div class="spst-modal-dialog" style="max-width:480px;">
        <div class="spst-modal-header">
            <h3><?php esc_html_e( 'Collect Fine', 'spst-library' ); ?></h3>
            <button class="spst-modal-close">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="collectFineForm">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_collect_fine">
                <input type="hidden" name="fine_id" id="collectFineId">
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Member', 'spst-library' ); ?></label>
                    <input type="text" id="collectFineMember" class="spst-input" readonly>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Balance Due', 'spst-library' ); ?></label>
                    <input type="text" id="collectFineBalance" class="spst-input" readonly>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Amount Collecting (₹) *', 'spst-library' ); ?></label>
                    <input type="number" name="amount" id="collectFineAmount" class="spst-input" min="1" step="0.01" required>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Payment Method', 'spst-library' ); ?></label>
                    <select name="payment_method" class="spst-input">
                        <option value="cash"><?php esc_html_e( 'Cash', 'spst-library' ); ?></option>
                        <option value="upi"><?php esc_html_e( 'UPI', 'spst-library' ); ?></option>
                        <option value="card"><?php esc_html_e( 'Card', 'spst-library' ); ?></option>
                        <option value="online"><?php esc_html_e( 'Online Transfer', 'spst-library' ); ?></option>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Remarks', 'spst-library' ); ?></label>
                    <input type="text" name="remarks" class="spst-input" placeholder="<?php esc_attr_e( 'Optional...', 'spst-library' ); ?>">
                </div>
                <div style="display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline spst-modal-close"><?php esc_html_e( 'Cancel', 'spst-library' ); ?></button>
                    <button type="submit" class="spst-btn spst-btn-success"><?php esc_html_e( 'Collect Payment', 'spst-library' ); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tabs
    document.querySelectorAll('.spst-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.spst-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.spst-tab-content').forEach(c => c.style.display = 'none');
            this.classList.add('active');
            document.getElementById('tab-' + this.dataset.tab).style.display = 'block';
        });
    });
    // Collect fine button
    document.querySelectorAll('.js-collect-fine').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('collectFineId').value    = this.dataset.fineId;
            document.getElementById('collectFineMember').value = this.dataset.member;
            document.getElementById('collectFineBalance').value = '₹' + parseFloat(this.dataset.balance).toFixed(2);
            document.getElementById('collectFineAmount').value  = this.dataset.balance;
            document.getElementById('collectFineModal').style.display = 'flex';
        });
    });
    document.querySelectorAll('.spst-modal-close, .spst-modal-overlay').forEach(function (el) {
        el.addEventListener('click', function () {
            document.querySelectorAll('.spst-modal').forEach(m => m.style.display = 'none');
        });
    });
});
</script>
