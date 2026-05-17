<?php
/**
 * Notifications Page
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$page_title    = __( 'Notifications', 'spst-library' );
$page_icon     = 'dashicons-bell';
$page_subtitle = __( 'Your recent alerts and messages', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-card">
        <div class="spst-card-body" id="notificationsContainer">
            <p style="color:#64748b;">Loading notifications...</p>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    fetch(SPST_Library.ajax_url + '?action=spst_get_notifications&_ajax_nonce=' + SPST_Library.nonces.notif)
        .then(r => r.json())
        .then(res => {
            const container = document.getElementById('notificationsContainer');
            if (!res.success || !res.data || res.data.length === 0) {
                container.innerHTML = '<p style="color:#64748b;">You have no new notifications.</p>';
                return;
            }
            let html = '<ul style="list-style:none;padding:0;margin:0;">';
            res.data.forEach(n => {
                const bg = n.is_read == 0 ? '#f0f9ff' : 'transparent';
                html += `<li style="padding:1rem;border-bottom:1px solid #e2e8f0;background:${bg};border-radius:4px;margin-bottom:.5rem;">
                    <strong>${n.title}</strong><br>
                    <span style="color:#475569;">${n.message}</span><br>
                    <small style="color:#94a3b8;">${n.created_at}</small>
                </li>`;
            });
            html += '</ul>';
            container.innerHTML = html;
        });
});
</script>
