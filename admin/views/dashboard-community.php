<?php
/**
 * Community Member Dashboard — public/community borrower portal.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! is_user_logged_in() ) { wp_die( 'Please log in.' ); }

$user_id    = get_current_user_id();
$user       = wp_get_current_user();
$db_issues  = new SPST_DB_Issues();
$db_fines   = new SPST_DB_Fines();
$db_members = new SPST_DB_Members();
$db_books   = new SPST_DB_Books();

$my_issues     = $db_issues->get_user_issues( $user_id, [ 'status' => 'issued' ] );
$my_fines      = $db_fines->get_user_fines( $user_id );
$my_membership = $db_members->get_user_membership( $user_id );
$total_fine    = max( 0, array_sum( array_column( $my_fines, 'amount' ) ) - array_sum( array_column( $my_fines, 'paid_amount' ) ) );
$featured      = $db_books->get_all_books( [ 'limit' => 6, 'status' => 'available' ] );

$page_title    = __( 'Community Library Portal', 'spst-library' );
$page_icon     = 'dashicons-admin-users';
$page_subtitle = sprintf( __( 'Welcome, %s', 'spst-library' ), esc_html( $user->display_name ) );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Membership Card -->
    <?php if ( $my_membership ) : ?>
    <div class="spst-card spst-membership-card" style="margin-bottom:1.5rem;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;">
        <div class="spst-card-body" style="display:flex;align-items:center;gap:2rem;">
            <div style="font-size:3.5rem;"><span class="dashicons dashicons-id-alt"></span></div>
            <div>
                <div style="font-size:1.1rem;font-weight:700;"><?php echo esc_html( $user->display_name ); ?></div>
                <div style="opacity:.85;font-size:.9rem;"><?php esc_html_e( 'Membership No:', 'spst-library' ); ?> <?php echo esc_html( $my_membership->membership_no ?? '—' ); ?></div>
                <div style="opacity:.85;font-size:.9rem;"><?php esc_html_e( 'Plan:', 'spst-library' ); ?> <?php echo esc_html( $my_membership->plan_name ?? '—' ); ?></div>
                <div style="opacity:.85;font-size:.9rem;"><?php esc_html_e( 'Valid Till:', 'spst-library' ); ?> <?php echo esc_html( SPST_Library_Helpers::format_date( $my_membership->expiry_date ) ); ?></div>
            </div>
            <div style="margin-left:auto;">
                <?php
                $days_left = $my_membership->expiry_date ? (int) ceil( ( strtotime( $my_membership->expiry_date ) - time() ) / DAY_IN_SECONDS ) : 0;
                $badge_cls = $days_left > 30 ? 'badge-success' : ( $days_left > 0 ? 'badge-warning' : 'badge-danger' );
                ?>
                <span class="spst-badge <?php echo esc_attr( $badge_cls ); ?>" style="font-size:.95rem;padding:.4rem .9rem;">
                    <?php echo $days_left > 0 ? esc_html( $days_left . ' days left' ) : esc_html__( 'Expired', 'spst-library' ); ?>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
            <div class="stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo $my_membership ? esc_html( ucfirst( $my_membership->status ) ) : '—'; ?></div>
                <div class="stat-label"><?php esc_html_e( 'Membership Status', 'spst-library' ); ?></div>
            </div>
        </div>
        <div class="spst-stat-card accent-purple">
            <div class="stat-icon"><span class="dashicons dashicons-search"></span></div>
            <div class="stat-body">
                <div class="stat-value"><?php echo count( $featured ); ?>+</div>
                <div class="stat-label"><?php esc_html_e( 'Books Available', 'spst-library' ); ?></div>
            </div>
        </div>
    </div>

    <!-- Currently Borrowed -->
    <?php if ( ! empty( $my_issues ) ) : ?>
    <div class="spst-card" style="margin-top:1.5rem;">
        <div class="spst-card-header"><h3><?php esc_html_e( 'My Borrowed Books', 'spst-library' ); ?></h3></div>
        <div class="spst-card-body">
            <table class="spst-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $my_issues as $issue ) :
                    $overdue = strtotime( $issue->due_date ) < time();
                ?>
                <tr>
                    <td><?php echo esc_html( $issue->title ?? '—' ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                    <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                    <td><span class="spst-badge <?php echo $overdue ? 'badge-danger' : 'badge-success'; ?>">
                        <?php echo $overdue ? esc_html__( 'Overdue', 'spst-library' ) : esc_html__( 'Active', 'spst-library' ); ?>
                    </span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Browse Available Books -->
    <div class="spst-card" style="margin-top:1.5rem;">
        <div class="spst-card-header">
            <h3><?php esc_html_e( 'Browse Books', 'spst-library' ); ?></h3>
            <div style="margin-left:auto;"><input type="text" id="communityBookSearch" class="spst-input" placeholder="<?php esc_attr_e( 'Search...', 'spst-library' ); ?>" style="max-width:240px;"></div>
        </div>
        <div class="spst-card-body">
            <div class="spst-books-browse-grid">
                <?php foreach ( $featured as $book ) : ?>
                <div class="spst-book-browse-card">
                    <?php if ( $book->cover_image ) : ?>
                    <img src="<?php echo esc_url( wp_get_attachment_url( $book->cover_image ) ); ?>" alt="<?php echo esc_attr( $book->title ); ?>">
                    <?php else : ?>
                    <div class="book-cover-placeholder"><span class="dashicons dashicons-book"></span></div>
                    <?php endif; ?>
                    <div class="book-meta">
                        <div class="book-title"><?php echo esc_html( $book->title ); ?></div>
                        <div class="book-author"><?php echo esc_html( $book->author_name ?? '—' ); ?></div>
                        <span class="spst-badge badge-<?php echo esc_attr( $book->available_copies > 0 ? 'success' : 'secondary' ); ?>">
                            <?php echo $book->available_copies > 0 ? esc_html__( 'Available', 'spst-library' ) : esc_html__( 'Checked Out', 'spst-library' ); ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
