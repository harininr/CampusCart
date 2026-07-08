<?php
/**
 * CampusCart – header.php
 * HTML <head> + Navbar
 * Params: $pageTitle (string), $extraCSS (array of CSS paths), $bodyClass (string)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../classes/Database.php';

// Build flash JSON for JS
$flashJson = json_encode(get_flash());
$pageTitle = isset($pageTitle) ? e($pageTitle) . ' – CampusCart' : 'CampusCart – Campus Marketplace';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="CampusCart – The exclusive campus marketplace for students to buy, sell, rent and borrow.">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $pageTitle ?></title>

  <!-- Font Awesome 6 (CDN – can be replaced with local copy) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous">

  <!-- Google Fonts – Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap">

  <!-- Global CSS -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">

  <?php if (!empty($extraCSS)): ?>
    <?php foreach ($extraCSS as $css): ?>
      <link rel="stylesheet" href="<?= APP_URL . '/assets/css/' . e($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
</head>
<body class="<?= isset($bodyClass) ? e($bodyClass) : '' ?>">

<!-- Flash data for JS -->
<div id="flash-data" data-flashes='<?= $flashJson ?>' style="display:none;"></div>

<!-- Global CSRF token for JS -->
<input type="hidden" id="csrf-token-global" value="<?= csrf_token() ?>">

<!-- Toast Container -->
<div id="toast-container" class="toast-container"></div>

<!-- Spinner Overlay -->
<div id="spinner-overlay" class="spinner-overlay">
  <div class="spinner"></div>
  <span class="spinner-text">Loading...</span>
</div>

<?php if ((is_student_logged_in() || is_admin_logged_in()) && !isset($noNavbar)): ?>
<!-- ===================== NAVBAR ===================== -->
<nav class="navbar">
  <button id="sidebar-toggle" style="background:none;border:none;color:white;font-size:20px;cursor:pointer;margin-right:12px;display:none;" class="navbar-mobile-toggle">
    <i class="fa-solid fa-bars"></i>
  </button>

  <a href="<?= APP_URL . (is_admin_logged_in() ? '/admin/index.php' : '/student/dashboard.php') ?>" class="navbar-brand">
    <div class="brand-icon"><i class="fa-solid fa-cart-shopping"></i></div>
    CampusCart
  </a>



  <div class="navbar-actions">

    <?php if (is_student_logged_in()):
      require_once __DIR__ . '/../classes/Notification.php';
      $notifModel = new Notification();
      $unreadCount = $notifModel->countUnread(current_student_id(), 'student');
    ?>
    <a href="<?= APP_URL ?>/marketplace/index.php" class="navbar-icon-btn" title="Marketplace">
      <i class="fa-solid fa-store"></i>
    </a>

    <a href="<?= APP_URL ?>/student/wishlist.php" class="navbar-icon-btn" title="Wishlist">
      <i class="fa-solid fa-heart"></i>
    </a>

    <a href="<?= APP_URL ?>/student/notifications.php" class="navbar-icon-btn" title="Notifications" id="notif-btn">
      <i class="fa-solid fa-bell"></i>
      <?php if ($unreadCount > 0): ?>
        <span class="badge-count" id="notif-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
      <?php endif; ?>
    </a>

    <div class="dropdown">
      <?php
        require_once __DIR__ . '/../classes/User.php';
        $userModel  = new User();
        $currentUser = $userModel->findById(current_student_id());
      ?>
      <img src="<?= $currentUser ? student_avatar($currentUser) : APP_URL . '/assets/images/default-avatar.svg' ?>"
           alt="Avatar" class="navbar-avatar" data-dropdown-trigger title="My Account">
      <div class="dropdown-menu">
        <div style="padding:0.75rem 1rem; border-bottom:1px solid var(--color-border);">
          <div style="font-weight:700; font-size:0.9rem;"><?= e($currentUser['name'] ?? 'Student') ?></div>
          <div style="font-size:0.75rem; color:var(--color-muted);"><?= e($currentUser['email'] ?? '') ?></div>
        </div>
        <a href="<?= APP_URL ?>/student/dashboard.php"     class="dropdown-item"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="<?= APP_URL ?>/student/profile.php"       class="dropdown-item"><i class="fa-solid fa-user"></i> My Profile</a>
        <a href="<?= APP_URL ?>/marketplace/create.php"    class="dropdown-item"><i class="fa-solid fa-plus"></i> New Listing</a>
        <a href="<?= APP_URL ?>/student/my_listings.php"   class="dropdown-item"><i class="fa-solid fa-list"></i> My Listings</a>
        <div class="dropdown-divider"></div>
        <a href="<?= APP_URL ?>/auth/logout.php"           class="dropdown-item" style="color:var(--color-danger);">
          <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
      </div>
    </div>

    <?php elseif (is_admin_logged_in()): ?>
    <div class="dropdown">
      <?php
        require_once __DIR__ . '/../classes/Admin.php';
        $adminModel   = new Admin();
        $currentAdmin = $adminModel->findById(current_admin_id());
      ?>
      <div data-dropdown-trigger style="cursor:pointer;display:flex;align-items:center;gap:8px;color:white;font-size:0.875rem;font-weight:600;">
        <div style="width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;">
          <i class="fa-solid fa-user-shield"></i>
        </div>
        <span class="d-md-none"><?= e($currentAdmin['name'] ?? 'Admin') ?></span>
      </div>
      <div class="dropdown-menu">
        <a href="<?= APP_URL ?>/admin/index.php"    class="dropdown-item"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <div class="dropdown-divider"></div>
        <a href="<?= APP_URL ?>/auth/logout.php"    class="dropdown-item" style="color:var(--color-danger);">
          <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
      </div>
    </div>
    <?php endif; ?>

  </div>
</nav>
<?php endif; ?>
