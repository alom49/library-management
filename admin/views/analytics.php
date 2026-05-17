<?php
/**
 * Analytics View (standalone)
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$analytics = new SPST_Analytics();
$popular   = $analytics->get_popular_books( 10 );
$dept      = $analytics->get_department_usage();

$page_title    = __( 'Library Analytics', 'spst-library' );
$page_icon     = 'dashicons-chart-bar';
$page_subtitle = __( 'Detailed statistics and insights', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">
    <div class="spst-grid-2col">
        <div class="spst-card">
            <div class="spst-card-header"><h3>Popular Books</h3></div>
            <div class="spst-card-body">
                <table class="spst-table">
                    <tr><th>Book</th><th>Issues</th></tr>
                    <?php foreach ( $popular as $b ) : ?>
                    <tr><td><?php echo esc_html($b->title); ?></td><td><?php echo esc_html($b->issue_count); ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
        <div class="spst-card">
            <div class="spst-card-header"><h3>Department Usage</h3></div>
            <div class="spst-card-body">
                <table class="spst-table">
                    <tr><th>Department</th><th>Issues</th></tr>
                    <?php foreach ( $dept as $d ) : ?>
                    <tr><td><?php echo esc_html($d->department); ?></td><td><?php echo esc_html($d->issue_count); ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
</div>
