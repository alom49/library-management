<?php
/**
 * Digital Library Manager Dashboard — manage e-resources, journals, downloads.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_digital' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_digital   = new SPST_DB_Digital();
$resources_data = $db_digital->get_resources( [] );
$all_resources  = $resources_data['items'];
$active_count  = count( $all_resources );
$total_dl      = array_sum( array_column( $all_resources, 'download_count' ) );

$page_title    = __( 'Digital Library Manager', 'spst-library' );
$page_icon     = 'dashicons-cloud';
$page_subtitle = __( 'Manage e-resources, journals & digital assets', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-stats-grid">
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-media-document"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $all_resources ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Total Resources', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( $active_count ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Active Resources', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-download"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo esc_html( number_format( $total_dl ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Total Downloads', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-admin-links"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( array_filter( $all_resources, fn( $r ) => $r->type === 'research_paper' ) ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Research Papers', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <!-- Upload New Resource -->
    <div class="spst-card" style="margin-bottom:1.5rem;">
        <div class="spst-card-header"><h3><?php esc_html_e( 'Upload New Resource', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <form id="uploadResourceForm" class="spst-form-grid" enctype="multipart/form-data">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_add_digital_resource">
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Title', 'spst-library' ); ?></label>
                    <input type="text" name="title" class="spst-input" required>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Resource Type', 'spst-library' ); ?></label>
                    <select name="type" class="spst-input">
                        <option value="ebook"><?php esc_html_e( 'E-Book', 'spst-library' ); ?></option>
                        <option value="pdf"><?php esc_html_e( 'PDF', 'spst-library' ); ?></option>
                        <option value="research_paper"><?php esc_html_e( 'Research Paper', 'spst-library' ); ?></option>
                        <option value="video"><?php esc_html_e( 'Video Lecture', 'spst-library' ); ?></option>
                        <option value="notes"><?php esc_html_e( 'Notes', 'spst-library' ); ?></option>
                        <option value="audiobook"><?php esc_html_e( 'Audiobook', 'spst-library' ); ?></option>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Access Level', 'spst-library' ); ?></label>
                    <select name="access_level" class="spst-input">
                        <option value="all"><?php esc_html_e( 'All Members', 'spst-library' ); ?></option>
                        <option value="student"><?php esc_html_e( 'Students Only', 'spst-library' ); ?></option>
                        <option value="faculty"><?php esc_html_e( 'Faculty Only', 'spst-library' ); ?></option>
                        <option value="premium"><?php esc_html_e( 'Premium Members', 'spst-library' ); ?></option>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'File / URL', 'spst-library' ); ?></label>
                    <input type="url" name="file_path" class="spst-input" placeholder="https://..." required>
                </div>
                <div class="spst-form-group" style="grid-column:1/-1;">
                    <label><?php esc_html_e( 'Description', 'spst-library' ); ?></label>
                    <textarea name="description" class="spst-input" rows="3"></textarea>
                </div>
                <div style="grid-column:1/-1;">
                    <button type="submit" class="spst-btn spst-btn-primary"><?php esc_html_e( 'Upload Resource', 'spst-library' ); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Resources Table -->
    <div class="spst-card">
        <div class="spst-card-header"><h3><?php esc_html_e( 'All Digital Resources', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <table class="spst-table spst-datatable" id="resourcesTable">
                <thead><tr>
                    <th><?php esc_html_e( 'Title', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Type', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Access', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Downloads', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $all_resources as $res ) : ?>
                <tr>
                    <td><?php echo esc_html( $res->title ); ?></td>
                    <td><?php echo esc_html( ucfirst( str_replace('_', ' ', $res->type) ) ); ?></td>
                    <td><span class="spst-badge badge-info"><?php echo esc_html( ucfirst( $res->access_level ?? 'all' ) ); ?></span></td>
                    <td><?php echo esc_html( number_format( $res->download_count ) ); ?></td>
                    <td><span class="spst-badge badge-success">Active</span></td>
                    <td>
                        <a href="<?php echo esc_url( $res->file_path ); ?>" target="_blank" class="spst-btn spst-btn-sm spst-btn-outline"><?php esc_html_e( 'View', 'spst-library' ); ?></a>
                        <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-resource" data-id="<?php echo esc_attr( $res->id ); ?>"><?php esc_html_e( 'Delete', 'spst-library' ); ?></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
