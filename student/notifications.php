<?php
/**
 * CampusCart – student/notifications.php
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Notification.php';

require_student();
$studentId = current_student_id();
$notifMdl  = new Notification();

// Mark all read if requested
if (isset($_GET['mark_all'])) {
    $notifMdl->markAllRead($studentId, 'student');
    set_flash('success', 'All notifications marked as read.');
    redirect(APP_URL . '/student/notifications.php');
}

$notifications = $notifMdl->getForUser($studentId, 'student', 50);
$unread = array_filter($notifications, fn($n) => !$n['is_read']);

$pageTitle = 'Notifications';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-bell" style="color:var(--color-accent);margin-right:8px;"></i>
        Notifications
      </h1>
      <p class="page-subtitle"><?= count($unread) ?> unread notification<?= count($unread) !== 1 ? 's' : '' ?></p>
    </div>
    <?php if ($unread): ?>
      <a href="?mark_all=1" class="btn btn-ghost">
        <i class="fa-solid fa-check-double"></i> Mark All Read
      </a>
    <?php endif; ?>
  </div>

  <div class="card">
    <div style="padding:0;">
      <?php if (empty($notifications)): ?>
        <div class="empty-state" style="padding:3rem;">
          <div class="empty-state-icon"><i class="fa-solid fa-bell-slash"></i></div>
          <h3>No notifications yet</h3>
          <p>You'll be notified about requests, acceptances, and reviews here.</p>
        </div>
      <?php else: ?>
        <?php foreach ($notifications as $notif):
          $iconClass = [
            'new_request'       => 'notif-new-request',
            'request_accepted'  => 'notif-request-accepted',
            'request_rejected'  => 'notif-request-rejected',
            'review_received'   => 'notif-review-received',
          ][$notif['type']] ?? 'notif-new-listing';
          $iconFa = [
            'new_request'       => 'fa-inbox',
            'request_accepted'  => 'fa-circle-check',
            'request_rejected'  => 'fa-circle-xmark',
            'review_received'   => 'fa-star',
          ][$notif['type']] ?? 'fa-bell';
        ?>
        <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>"
             style="<?= $notif['link'] ? 'cursor:pointer;' : '' ?>"
             onclick="<?= $notif['link'] ? "markNotificationRead({$notif['id']},'" . e($notif['link']) . "')" : '' ?>">
          <div class="notification-icon <?= $iconClass ?>">
            <i class="fa-solid <?= $iconFa ?>"></i>
          </div>
          <div class="notification-content" style="flex:1;">
            <div class="notification-title"><?= e($notif['title']) ?></div>
            <div class="notification-message"><?= e($notif['message']) ?></div>
            <div class="notification-time"><?= time_ago($notif['created_at']) ?></div>
          </div>
          <?php if (!$notif['is_read']): ?>
            <div class="unread-dot"></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
