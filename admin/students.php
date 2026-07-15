<?php
/**
 * CampusCart – admin/students.php
 * Manage all students
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/User.php';

require_admin();
$db       = Database::getInstance();
$adminMdl = new Admin();
$userMdl  = new User();

// Handle actions
if (is_post() && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action    = $_POST['action']     ?? '';
    $studentId = (int)($_POST['student_id'] ?? 0);

    if ($studentId > 0) {
        switch ($action) {
            case 'suspend':
                $db->query("UPDATE students SET is_active=0 WHERE id=?", "i", [$studentId]);
                $adminMdl->log(current_admin_id(), 'admin', 'SUSPEND_USER', "Suspended student #{$studentId}");
                set_flash('success', 'Student suspended.');
                break;
            case 'activate':
                $db->query("UPDATE students SET is_active=1 WHERE id=?", "i", [$studentId]);
                $adminMdl->log(current_admin_id(), 'admin', 'ACTIVATE_USER', "Activated student #{$studentId}");
                set_flash('success', 'Student re-activated.');
                break;
            case 'delete':
                $db->query("UPDATE students SET is_active=0 WHERE id=?", "i", [$studentId]);
                $adminMdl->log(current_admin_id(), 'admin', 'DELETE_USER', "Deleted student #{$studentId}");
                set_flash('success', 'Student removed.');
                break;
        }
    }
    redirect(APP_URL . '/admin/students.php');
}

// Filters
$search   = trim($_GET['q']     ?? '');
$dept     = trim($_GET['dept']  ?? '');
$status   = $_GET['status']     ?? 'active';

$where  = "WHERE 1=1";
$params = [];
$types  = "";

if ($search) {
    $where  .= " AND (s.name LIKE ? OR s.email LIKE ? OR s.roll_number LIKE ?)";
    $params[] = "%{$search}%"; $params[] = "%{$search}%"; $params[] = "%{$search}%";
    $types  .= "sss";
}
if ($dept) {
    $where  .= " AND s.department=?";
    $params[] = $dept;
    $types  .= "s";
}
if ($status === 'active') {
    $where .= " AND s.is_active=1";
} elseif ($status === 'suspended') {
    $where .= " AND s.is_active=0";
}

$students = $db->fetchAll(
    "SELECT s.*,
            COUNT(DISTINCT l.id) AS listing_count,
            COUNT(DISTINCT t.id) AS txn_count
     FROM students s
     LEFT JOIN listings l ON s.id=l.student_id AND l.status='active'
     LEFT JOIN transactions t ON s.id=t.buyer_id OR s.id=t.seller_id
     {$where}
     GROUP BY s.id
     ORDER BY s.created_at DESC",
    $types ?: null, $params ?: null
);

$departments = $db->fetchAll("SELECT DISTINCT department FROM students WHERE department!='' ORDER BY department");

$pageTitle = 'Student Management';
$extraCSS  = ['admin.css'];
$extraJS   = ['admin.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-users" style="color:var(--color-accent);margin-right:8px;"></i>
        Students
      </h1>
      <p class="page-subtitle"><?= count($students) ?> student<?= count($students) !== 1 ? 's' : '' ?> found</p>
    </div>
  </div>

  <!-- Filter Bar -->
  <div class="admin-filter-bar">
    <form method="GET" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
      <div class="data-table-search" style="flex:1;min-width:200px;">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Search name, email, roll..." value="<?= e($search) ?>">
      </div>
      <select name="dept">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= e($d['department']) ?>" <?= $dept === $d['department'] ? 'selected' : '' ?>>
            <?= e($d['department']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="status">
        <option value="all"      <?= $status === 'all' ? 'selected' : '' ?>>All Status</option>
        <option value="active"   <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="suspended"<?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-filter"></i> Filter
      </button>
      <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-ghost btn-sm">Reset</a>
    </form>
  </div>

  <div class="data-table-card">
    <div class="data-table-header">
      <div class="data-table-title"><i class="fa-solid fa-users"></i> Student Directory</div>
      <div class="data-table-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="admin-table-search" placeholder="Quick filter...">
      </div>
    </div>
    <div class="table-wrapper" style="border:none;box-shadow:none;">
      <table>
        <thead>
          <tr>
            <th><input type="checkbox" id="select-all"></th>
            <th>Student</th>
            <th>Department</th>
            <th>Year</th>
            <th>Roll No.</th>
            <th>Listings</th>
            <th>Transactions</th>
            <th>Rating</th>
            <th>Joined</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="11" style="text-align:center;padding:2rem;color:var(--color-muted);">No students found.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $stu): ?>
            <tr data-searchable>
              <td><input type="checkbox" class="row-checkbox" value="<?= $stu['id'] ?>"></td>
              <td>
                <div class="student-table-avatar">
                  <div class="student-table-img">
                    <?= strtoupper(substr($stu['name'], 0, 1)) ?>
                  </div>
                  <div class="student-table-info">
                    <div class="student-table-name"><?= e($stu['name']) ?></div>
                    <div class="student-table-email"><?= e($stu['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($stu['department'] ?? '–') ?></td>
              <td><?= e($stu['year'] ?? '–') ?></td>
              <td><?= e($stu['roll_number'] ?? '–') ?></td>
              <td style="text-align:center;"><?= $stu['listing_count'] ?></td>
              <td style="text-align:center;"><?= $stu['txn_count'] ?></td>
              <td>
                <?php if ($stu['average_rating']): ?>
                  <span style="display:flex;align-items:center;gap:4px;">
                    <i class="fa-solid fa-star" style="color:#F59E0B;font-size:12px;"></i>
                    <?= number_format($stu['average_rating'], 1) ?>
                  </span>
                <?php else: ?>–<?php endif; ?>
              </td>
              <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($stu['created_at']) ?></td>
              <td><?= $stu['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Suspended</span>' ?></td>
              <td>
                <div class="table-actions">
                  <form method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
                    <?php if ($stu['is_active']): ?>
                      <input type="hidden" name="action" value="suspend">
                      <button type="submit" class="action-btn action-btn-suspend" title="Suspend"
                              onclick="return confirm('Suspend <?= e($stu['name']) ?>?')">
                        <i class="fa-solid fa-ban"></i>
                      </button>
                    <?php else: ?>
                      <input type="hidden" name="action" value="activate">
                      <button type="submit" class="action-btn action-btn-view" title="Activate">
                        <i class="fa-solid fa-check"></i>
                      </button>
                    <?php endif; ?>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Bulk Actions Bar -->
  <div id="bulk-action-bar" style="display:none;position:fixed;bottom:1.5rem;left:50%;transform:translateX(-50%);background:var(--color-dark-green);color:white;padding:0.75rem 1.5rem;border-radius:var(--radius-full);box-shadow:var(--shadow-lg);align-items:center;gap:1rem;z-index:50;">
    <span class="bulk-count" style="font-weight:700;">0 selected</span>
    <button class="btn btn-sm" style="background:rgba(239,68,68,0.2);color:#FCA5A5;border:1px solid rgba(239,68,68,0.4);">
      <i class="fa-solid fa-ban"></i> Bulk Suspend
    </button>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
