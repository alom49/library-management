<?php
/**
 * Reading Room Bookings Page
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$db_bookings = new SPST_DB_Bookings();
$bookings    = $db_bookings->get_bookings( [] );

$page_title    = __( 'Reading Room Bookings', 'spst-library' );
$page_icon     = 'dashicons-calendar-alt';
$page_subtitle = __( 'Manage study and reading room reservations', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-card">
        <div class="spst-card-body">
            <table class="spst-table spst-datatable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Room</th>
                        <th>User</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $bookings['items'] ?? [] as $booking ) : ?>
                    <tr>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $booking->booking_date ) ); ?></td>
                        <td><?php echo esc_html( $booking->room_name ); ?></td>
                        <td><?php echo esc_html( $booking->user_name ); ?></td>
                        <td><?php echo esc_html( $booking->start_time . ' - ' . $booking->end_time ); ?></td>
                        <td><span class="spst-badge badge-<?php echo $booking->status === 'confirmed' ? 'success' : ($booking->status === 'cancelled' ? 'danger' : 'warning'); ?>"><?php echo esc_html( ucfirst( $booking->status ) ); ?></span></td>
                        <td>
                            <?php if ( $booking->status === 'pending' && current_user_can( 'spst_manage_bookings' ) ) : ?>
                            <button class="spst-btn spst-btn-sm spst-btn-success js-confirm-booking" data-id="<?php echo esc_attr( $booking->id ); ?>">Confirm</button>
                            <button class="spst-btn spst-btn-sm spst-btn-danger js-cancel-booking" data-id="<?php echo esc_attr( $booking->id ); ?>">Cancel</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.js-confirm-booking, .js-cancel-booking').forEach(btn => {
    btn.addEventListener('click', function() {
        const action = this.classList.contains('js-confirm-booking') ? 'spst_confirm_booking' : 'spst_cancel_booking';
        if (!confirm('Are you sure?')) return;
        
        const fd = new FormData();
        fd.append('action', action);
        fd.append('booking_id', this.dataset.id);
        fd.append('nonce', SPST_Library.nonces.booking);
        
        fetch(SPST_Library.ajax_url, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.success) location.reload();
                else alert(res.data.message || 'Error');
            });
    });
});
</script>
