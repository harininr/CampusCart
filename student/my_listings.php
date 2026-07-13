<?php
/**
 * CampusCart – student/my_listings.php
 * Manage student's own listings
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/Transaction.php';

require_student();
$studentId = current_student_id();
$listMdl   = new Listing();
$txnMdl    = new Transaction();
$db        = Database::getInstance();

// Handle status toggle / delete
if (isset($_GET['action'], $_GET['id']) && verify_csrf($_GET['csrf'] ?? '')) {
    $lid    = (int)$_GET['id'];
    $action = $_GET['action'];
    $listing = $listMdl->findById($lid);

    if ($listing && $listing['student_id'] == $studentId) {
        if ($action === 'deactivate') {
            $db->query("UPDATE listings SET status='inactive' WHERE id=?", "i", [$lid]);
            set_flash('success', 'Listing deactivated.');
        } elseif ($action === 'activate') {
            $db->query("UPDATE listings SET status='active' WHERE id=?", "i", [$lid]);
            set_flash('success', 'Listing activated.');
        } elseif ($action === 'delete') {
            $db->query("UPDATE listings SET status='deleted' WHERE id=?", "i", [$lid]);
            set_flash('success', 'Listing deleted.');
        }
    }
    redirect(APP_URL . '/student/my_listings.php');
}

$statusFilter = $_GET['status'] ?? 'active';
$allowedStatus = ['active','inactive','sold','deleted'];
if (!in_array($statusFilter, $allowedStatus)) $statusFilter = 'active';

$listings = $db->fetchAll(
    "SELECT l.*, c.name AS category_name, c.icon AS category_icon,
            (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image,
            (SELECT COUNT(*) FROM transactions WHERE listing_id=l.id AND status='pending') AS pending_requests
     FROM listings l
     JOIN categories c ON l.category_id=c.id
     WHERE l.student_id=? AND l.status=?
     ORDER BY l.created_at DESC",
    "is", [$studentId, $statusFilter]
);

// Counts per status
$counts = [];
foreach ($allowedStatus as $st) {
    $counts[$st] = (int)$db->fetchValue(
        "SELECT COUNT(*) FROM listings WHERE student_id=? AND status=?",
        "is", [$studentId, $st]
    );
}

$pageTitle = 'My Listings';
$extraCSS  = ['marketplace.css','dashboard.css'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-list-check" style="color:var(--color-accent);margin-right:8px;"></i>
        My Listings
      </h1>
      <p class="page-subtitle">Manage all your marketplace listings.</p>
    </div>
    <a href="<?= APP_URL ?>/marketplace/create.php" class="btn btn-primary">
      <i class="fa-solid fa-plus"></i> New Listing
    </a>
  </div>

  <!-- Status Tabs -->
  <div class="type-filter-tabs" style="margin-bottom: var(--space-6);display:inline-flex;">
    <?php foreach ($allowedStatus as $st): ?>
      <a href="?status=<?= $st ?>"
         class="type-tab <?= $statusFilter === $st ? 'active' : '' ?>">
        <?= ucfirst($st) ?>
        <?php if ($counts[$st] > 0): ?>
          <span class="badge badge-secondary" style="font-size:10px;"><?= $counts[$st] ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($listings)): ?>
    <div class="empty-state card" style="padding:3rem;">
      <div class="empty-state-icon"><i class="fa-solid fa-store"></i></div>
      <h3>No <?= $statusFilter ?> listings</h3>
      <p>
        <?php if ($statusFilter === 'active'): ?>
          <a href="<?= APP_URL ?>/marketplace/create.php">Create your first listing</a> to start selling.
        <?php else: ?>
          No listings in this status.
        <?php endif; ?>
      </p>
    </div>
  <?php else: ?>
    <div class="data-table-card">
      <div class="table-wrapper" style="border:none;box-shadow:none;">
        <table>
          <thead>
            <tr>
              <th>Listing</th>
              <th>Category</th>
              <th>Type</th>
              <th>Price</th>
              <th>Condition</th>
              <th>Views</th>
              <th>Pending</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $l): ?>
            <tr>
              <td>
                <div class="student-table-avatar">
                  <?php if ($l['primary_image']): ?>
                    <img src="<?= UPLOAD_URL ?>listings/<?= e($l['primary_image']) ?>"
                         style="width:44px;height:44px;border-radius:8px;object-fit:cover;">
                  <?php else: ?>
                    <div class="student-table-img" style="border-radius:8px;width:44px;height:44px;">
                      <i class="fa-solid <?= e($l['category_icon']) ?>"></i>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div style="font-weight:600;font-size:0.875rem;"><?= e(truncate($l['title'], 35)) ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($l['category_name']) ?></td>
              <td><?= listing_type_badge($l['listing_type']) ?></td>
              <td style="font-weight:700;color:var(--color-primary);">
                <?php if ($l['listing_type'] === 'sell'): ?>
                  <?= format_price($l['price']) ?>
                <?php elseif ($l['listing_type'] === 'rent'): ?>
                  <?= format_price($l['rental_price_per_day']) ?>/day
                <?php else: ?>
                  Free
                <?php endif; ?>
              </td>
              <td><?= condition_badge($l['condition_type']) ?></td>
              <td style="color:var(--color-muted);"><?= $l['view_count'] ?></td>
              <td>
                <?php if ($l['pending_requests'] > 0): ?>
                  <span class="badge badge-warning"><?= $l['pending_requests'] ?> pending</span>
                <?php else: ?>
                  <span style="color:var(--color-muted);font-size:0.8rem;">None</span>
                <?php endif; ?>
              </td>
              <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($l['created_at']) ?></td>
              <td>
                <div class="table-actions">
                  <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>"
                     class="action-btn action-btn-view" title="View"><i class="fa-solid fa-eye"></i></a>
                  <a href="<?= APP_URL ?>/marketplace/edit.php?id=<?= $l['id'] ?>"
                     class="action-btn action-btn-edit" title="Edit"><i class="fa-solid fa-pen"></i></a>
                  <?php if ($l['status'] === 'active'): ?>
                    <a href="?action=deactivate&id=<?= $l['id'] ?>&csrf=<?= csrf_token() ?>"
                       class="action-btn action-btn-suspend" title="Deactivate"
                       onclick="return confirm('Deactivate this listing?')">
                      <i class="fa-solid fa-pause"></i>
                    </a>
                  <?php elseif ($l['status'] === 'inactive'): ?>
                    <a href="?action=activate&id=<?= $l['id'] ?>&csrf=<?= csrf_token() ?>"
                       class="action-btn action-btn-view" title="Activate">
                      <i class="fa-solid fa-play"></i>
                    </a>
                  <?php endif; ?>
                  <?php if ($l['status'] !== 'deleted'): ?>
                    <a href="?action=delete&id=<?= $l['id'] ?>&csrf=<?= csrf_token() ?>"
                       class="action-btn action-btn-delete" title="Delete"
                       onclick="return confirm('Delete this listing permanently?')">
                      <i class="fa-solid fa-trash"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
