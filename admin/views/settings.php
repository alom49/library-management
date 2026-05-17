<?php
/**
 * Settings Page
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied.' ); }

$settings = get_option( 'spst_library_settings', array() );

$page_title    = __( 'Settings', 'spst-library' );
$page_icon     = 'dashicons-admin-settings';
$page_subtitle = __( 'Configure library system preferences', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-card">
        <div class="spst-card-body">
            <form id="spstSettingsForm" class="spst-form-grid">
                <?php wp_nonce_field( 'spst_settings_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_settings">
                
                <h3 style="grid-column:1/-1;margin-bottom:1rem;border-bottom:1px solid #e2e8f0;padding-bottom:.5rem;">General Settings</h3>
                <div class="spst-form-group">
                    <label>Library Name</label>
                    <input type="text" name="library_name" class="spst-input" value="<?php echo esc_attr( $settings['library_name'] ?? 'SPST Smart Library' ); ?>">
                </div>
                <div class="spst-form-group">
                    <label>Contact Email</label>
                    <input type="email" name="library_email" class="spst-input" value="<?php echo esc_attr( $settings['library_email'] ?? get_option( 'admin_email' ) ); ?>">
                </div>
                
                <h3 style="grid-column:1/-1;margin-bottom:1rem;margin-top:1rem;border-bottom:1px solid #e2e8f0;padding-bottom:.5rem;">Issue & Fine Rules</h3>
                <div class="spst-form-group">
                    <label>Fine Per Day (₹)</label>
                    <input type="number" name="fine_per_day" class="spst-input" value="<?php echo esc_attr( $settings['fine_per_day'] ?? 2 ); ?>" min="0">
                </div>
                <div class="spst-form-group">
                    <label>Max Renewals</label>
                    <input type="number" name="max_renewals" class="spst-input" value="<?php echo esc_attr( $settings['max_renewals'] ?? 2 ); ?>" min="0">
                </div>
                
                <div style="grid-column:1/-1;margin-top:2rem;">
                    <button type="submit" class="spst-btn spst-btn-primary">Save Settings</button>
                    <span id="settingsMsg" style="margin-left:1rem;"></span>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('spstSettingsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    const msg = document.getElementById('settingsMsg');
    btn.disabled = true;
    msg.textContent = 'Saving...';
    msg.style.color = '#64748b';
    
    fetch(SPST_Library.ajax_url, {
        method: 'POST',
        body: new FormData(this)
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        msg.textContent = res.data.message || 'Saved';
        msg.style.color = res.success ? '#10b981' : '#ef4444';
        setTimeout(() => msg.textContent = '', 3000);
    });
});
</script>
