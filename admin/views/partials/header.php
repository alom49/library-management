<?php
/**
 * Shared dashboard header partial.
 *
 * Usage: require SPST_LIB_PATH . 'admin/views/partials/header.php';
 * Expected vars: $page_title, $page_icon, $page_subtitle, $header_actions (optional HTML)
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$current_user = wp_get_current_user();
$avatar_letter = strtoupper( substr( $current_user->display_name, 0, 1 ) );
$role = SPST_Library_Roles::get_user_role();
$role_labels = array(
    'administrator'        => 'Super Admin',
    'spst_principal'       => 'Principal',
    'spst_director'        => 'Director',
    'spst_librarian'       => 'Librarian',
    'spst_asst_librarian'  => 'Asst. Librarian',
    'spst_faculty'         => 'Faculty',
    'spst_student'         => 'Student',
    'spst_community_member'=> 'Community Member',
    'spst_guest_reader'    => 'Guest Reader',
    'spst_accountant'      => 'Accountant',
    'spst_digital_manager' => 'Digital Manager',
);
$role_label = $role_labels[ $role ] ?? 'User';
?>
<div class="spst-page-header">
  <div>
    <h1><?php echo esc_html( $page_icon ?? '📚' ); ?> <?php echo esc_html( $page_title ?? 'SPST Library' ); ?></h1>
    <div class="spst-header-meta">
      <?php echo esc_html( $page_subtitle ?? 'School of Pharmaceutical Science and Technology' ); ?>
      &nbsp;·&nbsp; <?php echo esc_html( current_time( 'l, d F Y' ) ); ?>
    </div>
  </div>
  <div class="spst-header-actions d-flex align-items-center gap-3 flex-wrap">
    <?php echo $header_actions ?? ''; ?>
    <!-- Dark mode toggle -->
    <button id="spst-dark-toggle" class="spst-dark-toggle" title="Toggle dark mode" aria-label="Toggle dark mode"></button>
    <!-- User pill -->
    <div class="d-flex align-items-center gap-2" style="background:rgba(255,255,255,.15);padding:6px 14px 6px 8px;border-radius:999px">
      <div class="spst-avatar" style="width:32px;height:32px;font-size:.8125rem"><?php echo esc_html( $avatar_letter ); ?></div>
      <div>
        <div style="font-size:.8125rem;font-weight:600;color:#fff;line-height:1.2"><?php echo esc_html( $current_user->display_name ); ?></div>
        <div style="font-size:.7rem;opacity:.75;color:#fff"><?php echo esc_html( $role_label ); ?></div>
      </div>
    </div>
  </div>
</div>
