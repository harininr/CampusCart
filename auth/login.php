<?php
/**
 * CampusCart – auth/login.php
 * Student and Admin Login
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Admin.php';

// Redirect if already logged in
if (is_student_logged_in()) redirect(APP_URL . '/student/dashboard.php');
if (is_admin_logged_in())   redirect(APP_URL . '/admin/index.php');

$role   = $_GET['role'] ?? 'student';
$errors = [];

if (is_post()) {
    // CSRF
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $errors[] = 'Email and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        } else {
            if ($role === 'admin') {
                $adminModel = new Admin();
                $admin      = $adminModel->authenticate($email, $password);

                if ($admin) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['role']     = 'admin';
                    $_SESSION['name']     = $admin['name'];

                    $adminModel->log($admin['id'], 'admin', 'LOGIN', 'Admin logged in');
                    set_flash('success', 'Welcome back, ' . $admin['name'] . '!');
                    redirect(APP_URL . '/admin/index.php');
                } else {
                    $errors[] = 'Invalid admin credentials.';
                }
            } else {
                $userModel = new User();
                $student   = $userModel->authenticate($email, $password);

                if ($student) {
                    session_regenerate_id(true);
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['role']       = 'student';
                    $_SESSION['name']       = $student['name'];

                    set_flash('success', 'Welcome back, ' . $student['name'] . '!');
                    redirect(APP_URL . '/student/dashboard.php');
                } else {
                    $errors[] = 'Invalid email or password. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $role === 'admin' ? 'Admin Login' : 'Student Login' ?> – CampusCart</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body>
<div id="toast-container" class="toast-container"></div>
<input type="hidden" id="csrf-token-global" value="<?= csrf_token() ?>">

<div class="auth-page">

  <!-- Left Panel -->
  <div class="auth-panel-left">
    <div class="auth-brand">
      <div class="auth-brand-icon"><i class="fa-solid fa-cart-shopping"></i></div>
      <span class="auth-brand-name">CampusCart</span>
    </div>
    <h2 class="auth-tagline">Your Campus<br><span>Marketplace</span><br>Awaits You</h2>
    <p class="auth-description">
      Buy, sell, rent and borrow from fellow students. The smartest way to save money on campus while helping others.
    </p>
    <div class="auth-features">
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <span>Verified students only – 100% secure</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-tags"></i></div>
        <span>19 categories for every campus need</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-star"></i></div>
        <span>Ratings and reviews on every transaction</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-leaf"></i></div>
        <span>Eco-friendly – reduce, reuse, recirculate</span>
      </div>
    </div>
  </div>

  <!-- Right Panel (Form) -->
  <div class="auth-panel-right">
    <div class="auth-form-wrapper">

      <?php if ($role === 'admin'): ?>
        <div class="auth-admin-badge"><i class="fa-solid fa-user-shield"></i> Administrator Login</div>
      <?php endif; ?>

      <div class="auth-form-header">
        <h1><?= $role === 'admin' ? 'Admin Login' : 'Welcome Back' ?></h1>
        <p><?= $role === 'admin' ? 'Sign in to the CampusCart admin panel.' : 'Sign in to your CampusCart account.' ?></p>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <i class="fa-solid fa-circle-xmark"></i>
          <span><?= e($errors[0]) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" class="auth-form" id="login-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">

        <div class="form-group">
          <label class="form-label" for="email">
            <i class="fa-solid fa-envelope" style="color:var(--color-secondary);margin-right:6px;"></i>
            Email Address
          </label>
          <div class="input-with-icon">
            <i class="input-icon fa-solid fa-envelope"></i>
            <input type="email" id="email" name="email" class="form-control"
                   placeholder="your@college.edu" required autocomplete="email"
                   value="<?= e($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">
            <i class="fa-solid fa-lock" style="color:var(--color-secondary);margin-right:6px;"></i>
            Password
          </label>
          <div class="input-with-icon" style="position:relative;">
            <i class="input-icon fa-solid fa-lock"></i>
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="Enter your password" required autocomplete="current-password"
                   style="padding-right:3rem;">
            <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="auth-submit-btn">
          <i class="fa-solid fa-right-to-bracket"></i>
          Sign In
        </button>
      </form>

      <?php if ($role !== 'admin'): ?>
      <div class="auth-divider" style="margin: 1.5rem 0;">or</div>
      <div class="auth-switch">
        Don't have an account?
        <a href="<?= APP_URL ?>/auth/register.php">Create one now</a>
      </div>
      <div class="auth-switch" style="margin-top:0.75rem;">
        <a href="<?= APP_URL ?>/auth/login.php?role=admin" style="color:var(--color-muted);font-size:0.8rem;">
          <i class="fa-solid fa-user-shield"></i> Admin Login
        </a>
      </div>
      <?php else: ?>
      <div class="auth-switch" style="margin-top:1.5rem;">
        <a href="<?= APP_URL ?>/auth/login.php" style="color:var(--color-muted);font-size:0.8rem;">
          <i class="fa-solid fa-graduation-cap"></i> Student Login
        </a>
      </div>
      <?php endif; ?>

      <!-- Demo credentials hint -->
      <div style="margin-top:1.5rem; padding:1rem; background:var(--color-light-green); border-radius:var(--radius-lg); font-size:var(--font-size-xs); color:var(--color-muted);">
        <div style="font-weight:700;color:var(--color-primary);margin-bottom:4px;">Demo Credentials</div>
        <?php if ($role === 'admin'): ?>
          Admin: <strong>admin@campuscart.edu</strong> / <strong>password</strong>
        <?php else: ?>
          Student: <strong>arjun@college.edu</strong> / <strong>password</strong>
        <?php endif; ?>
      </div>

    </div>
  </div>

</div>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  const icon  = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fa-solid fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fa-solid fa-eye';
  }
}

document.getElementById('login-form').addEventListener('submit', (e) => {
  const email = document.getElementById('email').value.trim();
  const pass  = document.getElementById('password').value;
  if (!email || !pass) {
    e.preventDefault();
    Toast.error('Validation Error', 'Please enter your email and password.');
  }
});
</script>
</body>
</html>
