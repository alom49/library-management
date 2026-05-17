<?php
/**
 * Members Management Page — add, edit, view members and memberships.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_members' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_members  = new SPST_DB_Members();
$members     = $db_members->get_all_memberships( [ 'limit' => 200 ] );
$plans       = $db_members->get_plans();
$expiring    = $db_members->get_expiring_memberships( 30 );

$page_title    = __( 'Member Management', 'spst-library' );
$page_icon     = 'dashicons-groups';
$page_subtitle = __( 'Manage library memberships and plans', 'spst-library' );
$header_actions = '<button class="spst-btn spst-btn-primary" id="openAddMemberModal"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html__( 'Add Membership', 'spst-library' ) . '</button>';
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Expiry Alerts -->
    <?php if ( ! empty( $expiring ) ) : ?>
    <div class="spst-alert spst-alert-warning" style="margin-bottom:1.5rem;">
        <span class="dashicons dashicons-warning"></span>
        <?php echo esc_html( sprintf( _n( '%d membership expires within 30 days.', '%d memberships expire within 30 days.', count( $expiring ), 'spst-library' ), count( $expiring ) ) ); ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="spst-stats-grid" style="margin-bottom:1.5rem;">
        <?php
        $active_count  = count( array_filter( $members, fn( $m ) => $m->status === 'active' ) );
        $expired_count = count( array_filter( $members, fn( $m ) => $m->status === 'expired' ) );
        ?>
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-groups"></span></div>
            <div class="stat-body"><div class="stat-value"><?php echo count( $members ); ?></div><div class="stat-label"><?php esc_html_e( 'Total Members', 'spst-library' ); ?></div></div>
        </div>
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="stat-body"><div class="stat-value"><?php echo esc_html( $active_count ); ?></div><div class="stat-label"><?php esc_html_e( 'Active', 'spst-library' ); ?></div></div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-clock"></span></div>
            <div class="stat-body"><div class="stat-value"><?php echo count( $expiring ); ?></div><div class="stat-label"><?php esc_html_e( 'Expiring Soon', 'spst-library' ); ?></div></div>
        </div>
        <div class="spst-stat-card accent-red">
            <div class="stat-icon"><span class="dashicons dashicons-dismiss"></span></div>
            <div class="stat-body"><div class="stat-value"><?php echo esc_html( $expired_count ); ?></div><div class="stat-label"><?php esc_html_e( 'Expired', 'spst-library' ); ?></div></div>
        </div>
    </div>

    <!-- Members Table -->
    <div class="spst-card">
        <div class="spst-card-body">
            <table class="spst-table spst-datatable" id="membersTable">
                <thead><tr>
                    <th><?php esc_html_e( 'Member No.', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Name', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Plan', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Start Date', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Expiry Date', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Books Issued', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $members as $m ) :
                    $days_left = $m->expiry_date ? (int) ceil( ( strtotime( $m->expiry_date ) - time() ) / DAY_IN_SECONDS ) : null;
                    $badge_cls = 'active' === $m->status ? ( $days_left !== null && $days_left <= 30 ? 'badge-warning' : 'badge-success' ) : ( 'expired' === $m->status ? 'badge-danger' : 'badge-secondary' );
                ?>
                <tr>
                    <td><code><?php echo esc_html( $m->membership_no ?? '—' ); ?></code></td>
                    <td>
                        <strong><?php echo esc_html( $m->member_name ?? '—' ); ?></strong><br>
                        <small style="color:#64748b;"><?php echo esc_html( $m->member_email ?? '' ); ?></small>
                    </td>
                    <td><?php echo esc_html( $m->plan_name ?? '—' ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_date( $m->start_date ) ); ?></td>
                    <td>
                        <?php echo esc_html( SPST_Library_Helpers::format_date( $m->expiry_date ) ); ?>
                        <?php if ( $days_left !== null && $days_left > 0 && $days_left <= 30 ) : ?>
                        <small class="text-warning"> (<?php echo esc_html( $days_left ); ?>d)</small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html( $m->total_issues ?? 0 ); ?></td>
                    <td><span class="spst-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( ucfirst( $m->status ) ); ?></span></td>
                    <td style="white-space:nowrap;">
                        <button class="spst-btn spst-btn-sm spst-btn-outline js-edit-member" data-id="<?php echo esc_attr( $m->id ); ?>"><?php esc_html_e( 'Edit', 'spst-library' ); ?></button>
                        <button class="spst-btn spst-btn-sm spst-btn-info js-print-id-card" data-id="<?php echo esc_attr( $m->id ); ?>"><?php esc_html_e( 'ID Card', 'spst-library' ); ?></button>
                        <?php if ( $m->status === 'expired' ) : ?>
                        <button class="spst-btn spst-btn-sm spst-btn-success js-renew-membership" data-id="<?php echo esc_attr( $m->id ); ?>"><?php esc_html_e( 'Renew', 'spst-library' ); ?></button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Membership Modal -->
<div class="spst-modal" id="memberModal" style="display:none;">
    <div class="spst-modal-overlay"></div>
    <div class="spst-modal-dialog">
        <div class="spst-modal-header">
            <h3><?php esc_html_e( 'Add Membership', 'spst-library' ); ?></h3>
            <button class="spst-modal-close">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="memberForm" class="spst-form-grid">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_membership">
                <input type="hidden" name="membership_id" id="membershipId" value="">
                <div class="spst-form-group" style="position:relative;">
                    <label><?php esc_html_e( 'WordPress User *', 'spst-library' ); ?></label>
                    <input type="text" id="memberUserSearch" name="user_search" class="spst-input js-member-search" placeholder="<?php esc_attr_e( 'Search user by name or email...', 'spst-library' ); ?>" autocomplete="off">
                    <input type="hidden" name="user_id" id="memberUserId">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Plan *', 'spst-library' ); ?></label>
                    <select name="plan_id" id="memberPlan" class="spst-input" required>
                        <option value=""><?php esc_html_e( 'Select Plan...', 'spst-library' ); ?></option>
                        <?php foreach ( $plans as $plan ) : ?>
                        <option value="<?php echo esc_attr( $plan->id ); ?>"><?php echo esc_html( $plan->name ); ?> — <?php echo esc_html( SPST_Library_Helpers::format_currency( (float) $plan->price ) ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Start Date', 'spst-library' ); ?></label>
                    <input type="date" name="start_date" class="spst-input" value="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Payment Status', 'spst-library' ); ?></label>
                    <select name="payment_status" class="spst-input">
                        <option value="paid"><?php esc_html_e( 'Paid', 'spst-library' ); ?></option>
                        <option value="pending"><?php esc_html_e( 'Pending', 'spst-library' ); ?></option>
                        <option value="waived"><?php esc_html_e( 'Waived', 'spst-library' ); ?></option>
                    </select>
                </div>
                <div style="grid-column:1/-1;display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline spst-modal-close"><?php esc_html_e( 'Cancel', 'spst-library' ); ?></button>
                    <button type="submit" class="spst-btn spst-btn-primary"><?php esc_html_e( 'Save Membership', 'spst-library' ); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('openAddMemberModal').addEventListener('click', function () {
        document.getElementById('membershipId').value = '';
        document.getElementById('memberForm').reset();
        document.getElementById('memberModal').style.display = 'flex';
    });
    document.querySelectorAll('.spst-modal-close, .spst-modal-overlay').forEach(function (el) {
        el.addEventListener('click', function () { document.getElementById('memberModal').style.display = 'none'; });
    });
});
</script>
