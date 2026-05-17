<?php
/**
 * Faculty Dashboard — personal books, department stats, digital resources.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! is_user_logged_in() ) { wp_die( 'Please log in.' ); }

$user_id      = get_current_user_id();
$user         = wp_get_current_user();
$db_issues    = new SPST_DB_Issues();
$db_digital   = new SPST_DB_Digital();
$db_fines     = new SPST_DB_Fines();

$my_issues    = $db_issues->get_user_issues( $user_id, [ 'status' => 'issued' ] );
$my_history   = $db_issues->get_user_issues( $user_id, [ 'limit' => 10 ] );
$my_fines     = $db_fines->get_user_fines( $user_id );
$total_fine   = array_sum( array_column( $my_fines, 'amount' ) ) - array_sum( array_column( $my_fines, 'paid_amount' ) );
$resources    = $db_digital->get_resources( [ 'limit' => 6, 'status' => 'active' ] );

$page_title    = __( 'Faculty Library Portal', 'spst-library' );
$page_icon     = 'dashicons-welcome-learn-more';
$page_subtitle = sprintf( __( 'Welcome, %s', 'spst-library' ), esc_html( $user->display_name ) );

require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>

<div class="spst-dashboard">

    <!-- Stat Cards -->
    <div class="spst-stats-grid">
        <div class="spst-stat-card accent-blue">
            <div class="stat-icon"><span class="dashicons dashicons-book"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $my_issues ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Books Issued', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-orange">
            <div class="stat-icon"><span class="dashicons dashicons-money-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo SPST_Library_Helpers::format_currency( $total_fine ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Outstanding Fine', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-green">
            <div class="stat-icon"><span class="dashicons dashicons-media-document"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $resources ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Digital Resources', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-backup"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $my_history ); ?></div>
                <div class="stat-label"><?php esc_html_e( 'Total Borrowed', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <div class="spst-grid-2col">

        <!-- Currently Issued Books -->
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Currently Issued Books', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <?php if ( empty( $my_issues ) ) : ?>
                    <p class="spst-empty"><?php esc_html_e( 'No books currently issued.', 'spst-library' ); ?></p>
                <?php else : ?>
                <table class="spst-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Book Title', 'spst-library' ); ?></th>
                            <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                            <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $my_issues as $issue ) :
                            $is_overdue = strtotime( $issue->due_date ) < time();
                        ?>
                        <tr>
                            <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                            <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                            <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                            <td>
                                <span class="spst-badge <?php echo $is_overdue ? 'badge-danger' : 'badge-success'; ?>">
                                    <?php echo $is_overdue ? esc_html__( 'Overdue', 'spst-library' ) : esc_html__( 'On Time', 'spst-library' ); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Digital Resources -->
        <div class="spst-card">
            <div class="spst-card-header">
                <h3><?php esc_html_e( 'Digital Library', 'spst-library' ); ?></h3>
            </div>
            <div class="spst-card-body">
                <?php if ( empty( $resources ) ) : ?>
                    <p class="spst-empty"><?php esc_html_e( 'No digital resources available.', 'spst-library' ); ?></p>
                <?php else : ?>
                <div class="spst-resource-grid">
                    <?php foreach ( $resources as $res ) : ?>
                    <div class="spst-resource-card">
                        <div class="resource-icon">
                            <span class="dashicons dashicons-media-document"></span>
                        </div>
                        <div class="resource-info">
                            <strong><?php echo esc_html( $res->title ); ?></strong>
                            <small><?php echo esc_html( ucfirst( $res->resource_type ) ); ?></small>
                        </div>
                        <a href="<?php echo esc_url( $res->file_url ); ?>" target="_blank" class="spst-btn spst-btn-sm spst-btn-outline">
                            <?php esc_html_e( 'Open', 'spst-library' ); ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Borrowing History -->
    <div class="spst-card" style="margin-top:1.5rem;">
        <div class="spst-card-header">
            <h3><?php esc_html_e( 'Borrowing History', 'spst-library' ); ?></h3>
        </div>
        <div class="spst-card-body">
            <table class="spst-table spst-datatable">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Book Title', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Return Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Fine Paid', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $my_history as $issue ) : ?>
                    <tr>
                        <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                        <td><?php echo esc_html( $issue->return_date ? SPST_Library_Helpers::format_date( $issue->return_date ) : '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $issue->fine_paid ?? 0 ) ); ?></td>
                        <td>
                            <span class="spst-badge badge-<?php echo esc_attr( $issue->status === 'returned' ? 'success' : ( $issue->status === 'overdue' ? 'danger' : 'info' ) ); ?>">
                                <?php echo esc_html( ucfirst( $issue->status ) ); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
