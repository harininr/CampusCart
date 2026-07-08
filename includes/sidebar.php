<?php
/**
 * CampusCart – sidebar.php
 * Left sidebar navigation
 * Params: $activeSection (string) – used to mark current section
 */

$isAdmin = is_admin_logged_in();
$isStudent = is_student_logged_in();

require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../classes/Message.php';
$notifModel = new Notification();
$unreadNotif = 0;

if ($isStudent) {
  $unreadNotif = $notifModel->countUnread(current_student_id(), 'student');
}

$currentPage = $_SERVER['REQUEST_URI'];

function navItem(string $href, string $icon, string $label, string $badge = '', string $currentPage = ''): string
{
  $active = str_contains($currentPage, $href) ? 'active' : '';
  $badgeHTML = $badge ? "<span class=\"badge-pill\">{$badge}</span>" : '';
  return "<a href=\"{$href}\" class=\"sidebar-item {$active}\"><i class=\"fa-solid {$icon}\"></i><span>{$label}</span>{$badgeHTML}</a>";
}
?>
<aside id="sidebar" class="sidebar <?= $isAdmin ? 'admin-sidebar' : '' ?>">
  <div class="sidebar-header">
    <a href="<?= APP_URL . ($isAdmin ? '/admin/index.php' : '/student/dashboard.php') ?>" class="sidebar-logo">
      <div class="sidebar-logo-icon"><i class="fa-solid fa-cart-shopping"></i></div>
      <span>CampusCart</span>
    </a>
  </div>

  <nav class="sidebar-nav">

    <?php if ($isStudent): ?>

      <div class="sidebar-section-label">Main</div>
      <?= navItem(APP_URL . '/student/dashboard.php', 'fa-gauge', 'Dashboard', '', $currentPage) ?>
      <?= navItem(APP_URL . '/marketplace/index.php', 'fa-store', 'Marketplace', '', $currentPage) ?>
      <?= navItem(APP_URL . '/marketplace/create.php', 'fa-circle-plus', 'New Listing', '', $currentPage) ?>

      <div class="sidebar-section-label">My Activity</div>
      <?= navItem(APP_URL . '/student/my_listings.php', 'fa-list-check', 'My Listings', '', $currentPage) ?>
      <?= navItem(APP_URL . '/student/wishlist.php', 'fa-heart', 'Wishlist', '', $currentPage) ?>


      <div class="sidebar-section-label">Account</div>
      <?php
      $msgMdl = new Message();
      $unreadMsgs = $msgMdl->getUnreadCount(current_student_id());
      ?>
      <?= navItem(APP_URL . '/student/messages.php', 'fa-envelope', 'Messages', $unreadMsgs > 0 ? (string) $unreadMsgs : '', $currentPage) ?>
      <?= navItem(APP_URL . '/student/notifications.php', 'fa-bell', 'Notifications', $unreadNotif > 0 ? (string) $unreadNotif : '', $currentPage) ?>
      <?= navItem(APP_URL . '/student/profile.php', 'fa-user', 'My Profile', '', $currentPage) ?>

    <?php elseif ($isAdmin): ?>

      <div class="sidebar-section-label">Overview</div>
      <?= navItem(APP_URL . '/admin/index.php', 'fa-gauge', 'Dashboard', '', $currentPage) ?>

      <div class="sidebar-section-label">Management</div>
      <?= navItem(APP_URL . '/admin/students.php', 'fa-users', 'Students', '', $currentPage) ?>
      <?= navItem(APP_URL . '/admin/listings.php', 'fa-store', 'Listings', '', $currentPage) ?>
      <?= navItem(APP_URL . '/admin/categories.php', 'fa-tags', 'Categories', '', $currentPage) ?>
      <?= navItem(APP_URL . '/admin/transactions.php', 'fa-receipt', 'Transactions', '', $currentPage) ?>
      <?= navItem(APP_URL . '/admin/reviews.php', 'fa-star', 'Reviews', '', $currentPage) ?>

      <div class="sidebar-section-label">Reports</div>
      <?= navItem(APP_URL . '/admin/reports.php', 'fa-chart-bar', 'Reports', '', $currentPage) ?>
      <?= navItem(APP_URL . '/admin/audit_logs.php', 'fa-shield-halved', 'Audit Logs', '', $currentPage) ?>

    <?php endif; ?>

    <!-- Logout always at bottom -->
    <div style="margin-top: auto; padding-top: 1rem;">
      <?= navItem(APP_URL . '/auth/logout.php', 'fa-right-from-bracket', 'Logout', '', '') ?>
    </div>

  </nav>

  <?php
  if ($isStudent) {
    require_once __DIR__ . '/../classes/User.php';
    $userModel = new User();
    $sidebarUser = $userModel->findById(current_student_id());
  } elseif ($isAdmin) {
    require_once __DIR__ . '/../classes/Admin.php';
    $adminMdl = new Admin();
    $sidebarUser = $adminMdl->findById(current_admin_id());
  }
  ?>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <?php if ($isAdmin): ?>
        <img src="<?= APP_URL ?>/assets/images/default-avatar.svg" alt="Avatar" class="sidebar-user-avatar"
          style="padding: 5px;">
      <?php else: ?>
        <img src="<?= student_avatar($sidebarUser) ?>" alt="Avatar" class="sidebar-user-avatar">
      <?php endif; ?>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= e($sidebarUser['name'] ?? 'User') ?></div>
        <div class="sidebar-user-role"><?= $isAdmin ? 'Administrator' : e($sidebarUser['department'] ?? 'Student') ?>
        </div>
      </div>
    </div>
  </div>

</aside>