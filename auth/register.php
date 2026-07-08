<?php
/**
 * CampusCart – auth/register.php
 * Student Registration
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

if (is_student_logged_in()) redirect(APP_URL . '/student/dashboard.php');
if (is_admin_logged_in())   redirect(APP_URL . '/admin/index.php');

$errors  = [];
$success = false;
$data    = [];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Refresh and try again.';
    } else {
        $data = [
            'name'        => trim($_POST['name']        ?? ''),
            'email'       => trim($_POST['email']       ?? ''),
            'password'    => $_POST['password']         ?? '',
            'confirm'     => $_POST['confirm_password'] ?? '',
            'phone'       => trim($_POST['phone']       ?? ''),
            'department'  => trim($_POST['department']  ?? ''),
            'year'        => trim($_POST['year']        ?? ''),
            'roll_number' => trim($_POST['roll_number'] ?? ''),
        ];

        // Validation
        if (empty($data['name']))        $errors[] = 'Full name is required.';
        if (strlen($data['name']) < 3)   $errors[] = 'Name must be at least 3 characters.';
        if (empty($data['email']))       $errors[] = 'Email address is required.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
        if (empty($data['password']))    $errors[] = 'Password is required.';
        if (strlen($data['password']) < 8)  $errors[] = 'Password must be at least 8 characters.';
        if ($data['password'] !== $data['confirm']) $errors[] = 'Passwords do not match.';
        if (empty($data['department']))  $errors[] = 'Department is required.';
        if (empty($data['year']))        $errors[] = 'Year of study is required.';

        if (empty($errors)) {
            $userModel = new User();

            if ($userModel->emailExists($data['email'])) {
                $errors[] = 'This email is already registered. Please login.';
            } elseif (!empty($data['roll_number']) && $userModel->rollExists($data['roll_number'])) {
                $errors[] = 'This roll number is already registered.';
            } else {
                $newId = $userModel->register($data);
                if ($newId > 0) {
                    session_regenerate_id(true);
                    $_SESSION['student_id'] = $newId;
                    $_SESSION['role']       = 'student';
                    $_SESSION['name']       = $data['name'];

                    set_flash('success', 'Welcome to CampusCart, ' . $data['name'] . '! Complete your profile to get started.');
                    redirect(APP_URL . '/student/dashboard.php');
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$departments = get_departments();
$years       = ['1st Year','2nd Year','3rd Year','4th Year','PG','PhD'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account – CampusCart</title>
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
    <h2 class="auth-tagline">Join the<br><span>Campus</span><br>Community</h2>
    <p class="auth-description">
      Create your free account and start buying, selling, renting and borrowing with fellow students on your campus today.
    </p>
    <div class="auth-features">
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-bolt"></i></div>
        <span>Quick setup – register in under 2 minutes</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-circle-dollar-to-slot"></i></div>
        <span>Save up to 70% compared to retail prices</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-users"></i></div>
        <span>Connect with students from all departments</span>
      </div>
      <div class="auth-feature">
        <div class="auth-feature-icon"><i class="fa-solid fa-lock"></i></div>
        <span>Your data is safe and private</span>
      </div>
    </div>
  </div>

  <!-- Right Panel (Form) -->
  <div class="auth-panel-right">
    <div class="auth-form-wrapper">

      <div class="auth-form-header">
        <h1>Create Account</h1>
        <p>Fill in the details below to join CampusCart.</p>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <i class="fa-solid fa-circle-xmark"></i>
          <div>
            <?php foreach ($errors as $err): ?>
              <div><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST" class="auth-form" id="register-form" novalidate>
        <?= csrf_field() ?>

        <!-- Full Name -->
        <div class="form-group">
          <label class="form-label" for="name">Full Name <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="input-icon fa-solid fa-user"></i>
            <input type="text" id="name" name="name" class="form-control"
                   placeholder="e.g. Arjun Sharma" required
                   value="<?= e($data['name'] ?? '') ?>">
          </div>
        </div>

        <!-- Email -->
        <div class="form-group">
          <label class="form-label" for="email">College Email <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="input-icon fa-solid fa-envelope"></i>
            <input type="email" id="email" name="email" class="form-control"
                   placeholder="you@college.edu" required autocomplete="email"
                   value="<?= e($data['email'] ?? '') ?>">
          </div>
        </div>

        <!-- Department & Year -->
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="department">Department <span class="required">*</span></label>
            <select id="department" name="department" class="form-control" required>
              <option value="">Select Department</option>
              <?php foreach ($departments as $dept): ?>
                <option value="<?= e($dept) ?>" <?= (($data['department'] ?? '') === $dept) ? 'selected' : '' ?>>
                  <?= e($dept) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="year">Year <span class="required">*</span></label>
            <select id="year" name="year" class="form-control" required>
              <option value="">Select Year</option>
              <?php foreach ($years as $yr): ?>
                <option value="<?= e($yr) ?>" <?= (($data['year'] ?? '') === $yr) ? 'selected' : '' ?>>
                  <?= e($yr) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Roll & Phone -->
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="roll_number">Roll Number</label>
            <div class="input-with-icon">
              <i class="input-icon fa-solid fa-id-card"></i>
              <input type="text" id="roll_number" name="roll_number" class="form-control"
                     placeholder="CS2022001"
                     value="<?= e($data['roll_number'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="phone">Phone Number</label>
            <div class="input-with-icon">
              <i class="input-icon fa-solid fa-phone"></i>
              <input type="tel" id="phone" name="phone" class="form-control"
                     placeholder="9876543210"
                     value="<?= e($data['phone'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- Password -->
        <div class="form-group">
          <label class="form-label" for="password">Password <span class="required">*</span></label>
          <div class="input-with-icon" style="position:relative;">
            <i class="input-icon fa-solid fa-lock"></i>
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="Min. 8 characters" required style="padding-right:3rem;">
            <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
          <div id="pwd-strength" style="margin-top:6px;"></div>
        </div>

        <!-- Confirm Password -->
        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm Password <span class="required">*</span></label>
          <div class="input-with-icon" style="position:relative;">
            <i class="input-icon fa-solid fa-lock-open"></i>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                   placeholder="Repeat your password" required style="padding-right:3rem;">
            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
              <i class="fa-solid fa-eye"></i>
            </button>
          </div>
        </div>

        <!-- Terms -->
        <div class="form-check">
          <input type="checkbox" id="terms" name="terms" required>
          <label for="terms" style="font-size:0.875rem;color:var(--color-muted);">
            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
          </label>
        </div>

        <button type="submit" class="auth-submit-btn">
          <i class="fa-solid fa-user-plus"></i>
          Create My Account
        </button>
      </form>

      <div class="auth-switch" style="margin-top:1.5rem;">
        Already have an account?
        <a href="<?= APP_URL ?>/auth/login.php">Sign in here</a>
      </div>

    </div>
  </div>

</div>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  const icon  = btn.querySelector('i');
  input.type  = input.type === 'password' ? 'text' : 'password';
  icon.className = input.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
}

// Password strength indicator
document.getElementById('password')?.addEventListener('input', function() {
  const val = this.value;
  const el  = document.getElementById('pwd-strength');
  let strength = 0;
  if (val.length >= 8)  strength++;
  if (/[A-Z]/.test(val)) strength++;
  if (/[0-9]/.test(val)) strength++;
  if (/[^A-Za-z0-9]/.test(val)) strength++;
  const labels = ['','Weak','Fair','Good','Strong'];
  const colors = ['','var(--color-danger)','var(--color-warning)','var(--color-info)','var(--color-success)'];
  el.innerHTML = val.length === 0 ? '' :
    `<div style="display:flex;align-items:center;gap:8px;font-size:0.75rem;">
       ${[1,2,3,4].map(i => `<div style="height:4px;flex:1;border-radius:99px;background:${i<=strength?colors[strength]:'var(--color-border)'}"></div>`).join('')}
       <span style="color:${colors[strength]};font-weight:700;">${labels[strength]}</span>
     </div>`;
});

// Confirm match check
document.getElementById('confirm_password')?.addEventListener('input', function() {
  const pass = document.getElementById('password').value;
  this.style.borderColor = this.value === pass ? 'var(--color-success)' : 'var(--color-danger)';
});

// Form submit validation
document.getElementById('register-form')?.addEventListener('submit', (e) => {
  const terms = document.getElementById('terms');
  if (!terms.checked) {
    e.preventDefault();
    Toast.error('Terms Required', 'Please accept the Terms of Service to continue.');
    return;
  }
  const pass    = document.getElementById('password').value;
  const confirm = document.getElementById('confirm_password').value;
  if (pass !== confirm) {
    e.preventDefault();
    Toast.error('Password Mismatch', 'Passwords do not match.');
    return;
  }
  Spinner.show('Creating account...');
});
</script>
</body>
</html>
