<?php
/**
 * CampusCart – student/profile.php
 * Student Profile Edit Page
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

require_student();
$studentId = current_student_id();
$userModel = new User();
$student   = $userModel->findById($studentId);

$errors  = [];
$success = false;

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $updateData = [
            'name'            => trim($_POST['name']        ?? ''),
            'phone'           => trim($_POST['phone']       ?? ''),
            'department'      => trim($_POST['department']  ?? ''),
            'year'            => trim($_POST['year']        ?? ''),
            'bio'             => trim($_POST['bio']         ?? ''),
            'pickup_location' => trim($_POST['pickup_location'] ?? ''),
        ];

        if (empty($updateData['name'])) $errors[] = 'Name is required.';
        if (strlen($updateData['name']) < 3) $errors[] = 'Name must be at least 3 characters.';

        // Profile picture upload
        if (!empty($_FILES['profile_picture']['tmp_name'])) {
            $file = $_FILES['profile_picture'];
            if (!in_array($file['type'], ['image/jpeg','image/png','image/webp'])) {
                $errors[] = 'Profile picture must be JPG, PNG, or WEBP.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile picture must be under 2MB.';
            } else {
                $uploadDir = UPLOAD_DIR . 'profiles/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $studentId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    // Delete old avatar
                    if ($student['profile_picture']) {
                        @unlink($uploadDir . $student['profile_picture']);
                    }
                    $updateData['profile_picture'] = $filename;
                }
            }
        }

        // Password change (optional)
        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 8) {
                $errors[] = 'New password must be at least 8 characters.';
            } elseif ($_POST['new_password'] !== $_POST['confirm_new_password']) {
                $errors[] = 'New passwords do not match.';
            } elseif (!password_verify($_POST['current_password'] ?? '', $student['password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $updateData['password'] = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            }
        }

        if (empty($errors)) {
            if ($userModel->update($studentId, $updateData)) {
                $_SESSION['name'] = $updateData['name'];
                set_flash('success', 'Profile updated successfully!');
                redirect(APP_URL . '/student/profile.php');
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Refresh student data
$student = $userModel->findById($studentId);

$db  = Database::getInstance();
$reviewStats = $db->fetchOne(
    "SELECT COUNT(*) AS count, COALESCE(AVG(rating),0) AS avg_rating
     FROM reviews WHERE reviewee_id=?", "i", [$studentId]
);
$totalListings = (int)$db->fetchValue("SELECT COUNT(*) FROM listings WHERE student_id=? AND status!='deleted'", "i", [$studentId]);

$departments = get_departments();
$years       = ['1st Year','2nd Year','3rd Year','4th Year','PG','PhD'];

$pageTitle = 'My Profile';
$extraCSS  = ['dashboard.css'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-user-pen" style="color:var(--color-accent);margin-right:8px;"></i>
        My Profile
      </h1>
      <p class="page-subtitle">Manage your personal information and account settings.</p>
    </div>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <i class="fa-solid fa-circle-xmark"></i>
      <div><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 2fr;gap:var(--space-6);align-items:flex-start;">

    <!-- Profile Card -->
    <div>
      <div class="profile-card" style="margin-bottom:var(--space-6);">
        <div class="profile-card-inner">
          <img src="<?= student_avatar($student) ?>" alt="Avatar" class="profile-card-avatar" id="avatar-preview">
          <div class="profile-card-info">
            <div class="profile-card-name"><?= e($student['name']) ?></div>
            <div class="profile-card-dept"><?= e($student['department'] ?? 'Department') ?></div>
            <div class="profile-card-year"><?= e($student['year'] ?? '') ?></div>
          </div>
        </div>
        <div class="profile-card-stats">
          <div class="profile-stat">
            <span class="profile-stat-number"><?= $totalListings ?></span>
            <span class="profile-stat-label">Listings</span>
          </div>
          <div class="profile-stat">
            <span class="profile-stat-number"><?= $reviewStats['count'] ?></span>
            <span class="profile-stat-label">Reviews</span>
          </div>
          <div class="profile-stat">
            <span class="profile-stat-number"><?= number_format((float)$reviewStats['avg_rating'], 1) ?></span>
            <span class="profile-stat-label">Avg Rating</span>
          </div>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa-solid fa-link"></i> Quick Links</div></div>
        <div style="padding:0.5rem 0;">
          <a href="<?= APP_URL ?>/student/my_listings.php"     class="sidebar-item" style="border-radius:0;"><i class="fa-solid fa-list-check"></i> My Listings</a>
          <a href="<?= APP_URL ?>/student/purchase_history.php"class="sidebar-item" style="border-radius:0;"><i class="fa-solid fa-bag-shopping"></i> Purchase History</a>
          <a href="<?= APP_URL ?>/student/wishlist.php"         class="sidebar-item" style="border-radius:0;"><i class="fa-solid fa-heart"></i> Wishlist</a>
        </div>
      </div>
    </div>

    <!-- Edit Form -->
    <div>
      <form method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <!-- Basic Info Card -->
        <div class="card" style="margin-bottom:var(--space-5);">
          <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-user"></i> Personal Information</div>
          </div>
          <div class="card-body">

            <!-- Avatar Upload -->
            <div class="form-group">
              <label class="form-label">Profile Picture</label>
              <div style="display:flex;align-items:center;gap:1rem;">
                <label for="profile_picture" style="cursor:pointer;">
                  <div class="btn btn-outline" style="font-size:0.875rem;">
                    <i class="fa-solid fa-camera"></i> Choose Photo
                  </div>
                </label>
                <input type="file" id="profile_picture" name="profile_picture"
                       accept="image/jpeg,image/png,image/webp" style="display:none;"
                       onchange="previewAvatar(this)">
                <span style="font-size:0.75rem;color:var(--color-muted);">JPG, PNG, WEBP – max 2MB</span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="name">Full Name <span class="required">*</span></label>
              <input type="text" id="name" name="name" class="form-control"
                     value="<?= e($student['name']) ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input type="email" class="form-control" value="<?= e($student['email']) ?>" disabled
                     style="background:var(--color-bg);opacity:0.7;">
              <div class="form-hint">Email cannot be changed for security reasons.</div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control"
                       value="<?= e($student['phone'] ?? '') ?>" placeholder="9876543210">
              </div>
              <div class="form-group">
                <label class="form-label">Roll Number</label>
                <input type="text" class="form-control" value="<?= e($student['roll_number'] ?? '') ?>" disabled
                       style="background:var(--color-bg);opacity:0.7;">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select id="department" name="department" class="form-control">
                  <option value="">Select Department</option>
                  <?php foreach ($departments as $dept): ?>
                    <option value="<?= e($dept) ?>" <?= $student['department'] === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="year">Year of Study</label>
                <select id="year" name="year" class="form-control">
                  <option value="">Select Year</option>
                  <?php foreach ($years as $yr): ?>
                    <option value="<?= e($yr) ?>" <?= $student['year'] === $yr ? 'selected' : '' ?>><?= e($yr) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="bio">Bio / About</label>
              <textarea id="bio" name="bio" class="form-control" rows="3"
                        placeholder="Tell other students about yourself..."><?= e($student['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
              <label class="form-label" for="pickup_location">Default Pickup Location</label>
              <input type="text" id="pickup_location" name="pickup_location" class="form-control"
                     value="<?= e($student['pickup_location'] ?? '') ?>"
                     placeholder="e.g. Main Gate, Hostel Block A">
            </div>
          </div>
        </div>

        <!-- Change Password -->
        <div class="card" style="margin-bottom:var(--space-5);">
          <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-lock"></i> Change Password</div>
          </div>
          <div class="card-body">
            <div class="form-hint" style="margin-bottom:1rem;">Leave these blank if you don't want to change your password.</div>
            <div class="form-group">
              <label class="form-label" for="current_password">Current Password</label>
              <input type="password" id="current_password" name="current_password" class="form-control"
                     placeholder="Enter current password">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control"
                       placeholder="Min. 8 characters">
              </div>
              <div class="form-group">
                <label class="form-label" for="confirm_new_password">Confirm New Password</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" class="form-control"
                       placeholder="Repeat new password">
              </div>
            </div>
          </div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary" style="padding:0.875rem 2rem;">
          <i class="fa-solid fa-floppy-disk"></i> Save Changes
        </button>
        <a href="<?= APP_URL ?>/student/dashboard.php" class="btn btn-ghost" style="margin-left:0.75rem;">
          <i class="fa-solid fa-xmark"></i> Cancel
        </a>
      </form>
    </div>

  </div>
</div>

<?php
$inlineScript = "
function previewAvatar(input) {
  const file = input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    const img = document.getElementById('avatar-preview');
    const placeholder = document.getElementById('avatar-preview-placeholder');
    img.src = e.target.result;
    img.style.display = 'block';
    if (placeholder) placeholder.style.display = 'none';
  };
  reader.readAsDataURL(file);
}
";
require_once __DIR__ . '/../includes/footer.php';
?>
