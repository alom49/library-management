<?php
/**
 * Student Dashboard — issued books, fines, digital resources, notifications.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! is_user_logged_in() ) { wp_die( 'Please log in.' ); }

$user_id      = get_current_user_id();
$user         = wp_get_current_user();
$db_issues    = new SPST_DB_Issues();
$db_fines     = new SPST_DB_Fines();
$db_members   = new SPST_DB_Members();
$db_notif     = new SPST_DB_Notifications();
$db_digital   = new SPST_DB_Digital();

$my_issues    = $db_issues->get_issues( array( 'user_id' => $user_id, 'status' => 'issued' ) );
$overdue      = $db_issues->get_issues( array( 'user_id' => $user_id, 'status' => 'overdue' ) );
$pending_fine = $db_fines->get_user_total_pending_fine( $user_id );
$membership   = $db_members->get_user_membership( $user_id );
$notifications = $db_notif->get_user_notifications( $user_id, 5 );
$ebooks       = $db_digital->get_resources( array( 'access_level' => 'student', 'per_page' => 6 ) );

$page_title    = 'My Library';
$page_icon     = '🎓';
$page_subtitle = 'Welcome back, ' . esc_html( $user->display_name );
?>
<div class="spst-wrap">
  <div id="spst-toast-container"></div>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <!-- Stats -->
  <div class="spst-stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr))">
    <div class="spst-stat-card primary">
      <div class="spst-stat-icon"><i class="bi bi-book-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $my_issues['total'] ); ?></div>
      <div class="spst-stat-label">Books Issued</div>
    </div>
    <div class="spst-stat-card danger">
      <div class="spst-stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <div class="spst-stat-value"><?php echo esc_html( $overdue['total'] ); ?></div>
      <div class="spst-stat-label">Overdue</div>
    </div>
    <div class="spst-stat-card warning">
      <div class="spst-stat-icon"><i class="bi bi-currency-rupee"></i></div>
      <div class="spst-stat-value">₹<?php echo esc_html( number_format( $pending_fine, 2 ) ); ?></div>
      <div class="spst-stat-label">Pending Fine</div>
    </div>
    <div class="spst-stat-card <?php echo $membership && 'active' === $membership->status ? 'success' : 'secondary'; ?>">
      <div class="spst-stat-icon"><i class="bi bi-person-badge-fill"></i></div>
      <div class="spst-stat-value" style="font-size:1.25rem"><?php echo $membership ? esc_html( $membership->status ) : 'None'; ?></div>
      <div class="spst-stat-label">Membership</div>
    </div>
  </div>

  <?php if ( $pending_fine > 0 ) : ?>
    <div class="spst-alert spst-alert-warning mb-4">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <div>You have a pending fine of <strong>₹<?php echo esc_html( number_format( $pending_fine, 2 ) ); ?></strong>. Please clear it at the library counter or via online payment.</div>
    </div>
  <?php endif; ?>

  <?php if ( $overdue['total'] > 0 ) : ?>
    <div class="spst-alert spst-alert-danger mb-4">
      <i class="bi bi-x-circle-fill"></i>
      <div>You have <strong><?php echo esc_html( $overdue['total'] ); ?> overdue book(s)</strong>. Late fine is accruing. Please return them immediately.</div>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- My Issued Books -->
    <div class="col-lg-7">
      <div class="spst-card">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-bookmark-fill text-primary"></i> My Issued Books</h3>
        </div>
        <div class="spst-card-body p-0">
          <?php if ( empty( $my_issues['items'] ) ) : ?>
            <div class="spst-empty py-5"><i class="bi bi-book"></i><h4>No books issued</h4><p>Browse the library catalog to find books.</p></div>
          <?php else : ?>
            <?php foreach ( $my_issues['items'] as $issue ) :
              $overdue_days = SPST_Library_Helpers::calculate_overdue_days( $issue->due_date );
            ?>
              <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                <?php if ( $issue->cover_image ) : ?>
                  <img src="<?php echo esc_url( $issue->cover_image ); ?>" class="spst-book-cover" alt="">
                <?php else : ?>
                  <div class="spst-book-cover-placeholder"><i class="bi bi-book"></i></div>
                <?php endif; ?>
                <div class="flex-grow-1">
                  <div class="spst-fw-600"><?php echo esc_html( $issue->book_title ); ?></div>
                  <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                    <span class="spst-text-muted" style="font-size:.8rem">
                      <i class="bi bi-calendar3"></i> Due: <?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?>
                    </span>
                    <?php if ( $overdue_days > 0 ) : ?>
                      <span class="spst-badge spst-badge-danger"><?php echo esc_html( $overdue_days ); ?>d overdue</span>
                    <?php else : ?>
                      <?php echo SPST_Library_Helpers::issue_status_label( $issue->status ); ?>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="text-end">
                  <?php if ( $overdue_days > 0 ) : ?>
                    <div class="text-danger spst-fw-600" style="font-size:.875rem">₹<?php echo esc_html( SPST_Library_Helpers::calculate_fine( $overdue_days ) ); ?></div>
                    <div class="spst-text-muted" style="font-size:.72rem">fine</div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Digital Resources -->
      <div class="spst-card mt-4">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-cloud-download-fill text-info"></i> Digital Library</h3>
        </div>
        <div class="spst-card-body">
          <?php if ( empty( $ebooks['items'] ) ) : ?>
            <div class="spst-empty py-3"><i class="bi bi-file-earmark"></i><p>No resources available.</p></div>
          <?php else : ?>
            <div class="row g-3">
              <?php foreach ( $ebooks['items'] as $res ) : ?>
                <div class="col-sm-6">
                  <div class="spst-card h-100" style="margin-bottom:0">
                    <div class="spst-card-body py-3">
                      <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:1.25rem"></i>
                        <span class="spst-badge spst-badge-info"><?php echo esc_html( ucfirst( $res->type ) ); ?></span>
                      </div>
                      <div class="spst-fw-600 mb-1" style="font-size:.875rem"><?php echo esc_html( mb_strimwidth( $res->title, 0, 40, '…' ) ); ?></div>
                      <div class="spst-text-muted" style="font-size:.75rem mb-2"><?php echo esc_html( $res->author ?? '' ); ?></div>
                      <div class="mt-2 d-flex gap-2">
                        <a href="#" class="spst-btn spst-btn-sm spst-btn-primary"><i class="bi bi-eye"></i> Read</a>
                        <?php if ( $res->allow_download ) : ?>
                          <a href="#" class="spst-btn spst-btn-sm spst-btn-outline"><i class="bi bi-download"></i></a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right Column: Membership Card + Notifications -->
    <div class="col-lg-5">
      <!-- ID / Membership Card -->
      <div class="spst-card mb-4">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-person-badge text-primary"></i> Library Card</h3>
        </div>
        <div class="spst-card-body d-flex justify-content-center">
          <div class="spst-id-card">
            <div class="d-flex align-items-center gap-3">
              <div class="spst-avatar" style="width:64px;height:64px;font-size:1.5rem;border:3px solid rgba(255,255,255,.3)">
                <?php echo esc_html( strtoupper( substr( $user->display_name, 0, 1 ) ) ); ?>
              </div>
              <div>
                <div class="id-name"><?php echo esc_html( $user->display_name ); ?></div>
                <div class="id-role">Student Member</div>
              </div>
            </div>
            <div class="id-no mt-3"><?php echo esc_html( $membership->member_card_no ?? 'Pending Membership' ); ?></div>
            <?php if ( $membership ) : ?>
              <div class="id-expiry">Valid until: <?php echo esc_html( SPST_Library_Helpers::format_date( $membership->expiry_date ) ); ?></div>
              <div class="mt-2"><?php echo SPST_Library_Helpers::membership_status_label( $membership->status ); ?></div>
            <?php else : ?>
              <div class="mt-2"><span class="spst-badge" style="background:rgba(255,255,255,.2);color:#fff">No Active Membership</span></div>
            <?php endif; ?>
            <div class="mt-3" style="font-size:.7rem;opacity:.6;text-align:right">SPST Smart Library · <?php echo esc_html( date( 'Y' ) ); ?></div>
          </div>
        </div>
      </div>

      <!-- Notifications -->
      <div class="spst-card">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-bell-fill text-warning"></i> Notifications</h3>
        </div>
        <div class="spst-card-body p-0">
          <?php if ( empty( $notifications ) ) : ?>
            <div class="spst-empty py-4"><i class="bi bi-bell-slash"></i><p>No notifications.</p></div>
          <?php else : ?>
            <?php foreach ( $notifications as $n ) : ?>
              <div class="px-4 py-3 border-bottom">
                <div class="d-flex justify-content-between align-items-start">
                  <div class="spst-fw-600" style="font-size:.875rem"><?php echo esc_html( $n->subject ); ?></div>
                  <span class="spst-text-muted" style="font-size:.7rem;white-space:nowrap"><?php echo esc_html( human_time_diff( strtotime( $n->created_at ), time() ) ); ?> ago</span>
                </div>
                <div class="spst-text-muted mt-1" style="font-size:.8rem"><?php echo wp_kses_post( wp_trim_words( $n->message, 15 ) ); ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Book Room Booking Quick Link -->
      <div class="spst-card mt-4">
        <div class="spst-card-header">
          <h3 class="spst-card-title"><i class="bi bi-building text-teal"></i> Reading Room</h3>
        </div>
        <div class="spst-card-body text-center">
          <i class="bi bi-door-open" style="font-size:2.5rem;color:var(--spst-primary);opacity:.7"></i>
          <p class="mt-2 spst-text-muted" style="font-size:.875rem">Book a quiet reading spot in our study rooms.</p>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=spst-library-bookings' ) ); ?>" class="spst-btn spst-btn-primary">
            <i class="bi bi-calendar-plus"></i> Book a Seat
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
