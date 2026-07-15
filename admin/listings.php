<?php
/**
 * CampusCart – admin/listings.php
 * Manage all marketplace listings
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Admin.php';

require_admin();
$db       = Database::getInstance();
$adminMdl = new Admin();

// Handle delete / status change
if (isset($_GET['action'], $_GET['id']) && verify_csrf($_GET['csrf'] ?? '')) {
    $lid    = (int)$_GET['id'];
    $action = $_GET['action'];

    switch ($action) {
        case 'delete':
            $db->query("UPDATE listings SET status='deleted' WHERE id=?", "i", [$lid]);
            $adminMdl->log(current_admin_id(), 'admin', 'DELETE_LISTING', "Deleted listing #{$lid}");
            set_flash('success', 'Listing deleted.');
            break;
        case 'deactivate':
            $db->query("UPDATE listings SET status='inactive' WHERE id=?", "i", [$lid]);
            set_flash('success', 'Listing deactivated.');
            break;
        case 'activate':
            $db->query("UPDATE listings SET status='active' WHERE id=?", "i", [$lid]);
            set_flash('success', 'Listing activated.');
            break;
    }
    redirect(APP_URL . '/admin/listings.php');
}

// Filters
$search    = trim($_GET['q']      ?? '');
$catFilter = (int)($_GET['cat']   ?? 0);
$typeFilter= trim($_GET['type']   ?? '');
$statusFilter = trim($_GET['status'] ?? 'active');

$where  = "WHERE 1=1";
$params = [];
$types  = "";

if ($search) {
    $where  .= " AND (l.title LIKE ? OR s.name LIKE ?)";
    $params[] = "%{$search}%"; $params[] = "%{$search}%";
    $types  .= "ss";
}
if ($catFilter) {
    $where  .= " AND l.category_id=?";
    $params[] = $catFilter;
    $types  .= "i";
}
if ($typeFilter) {
    $where  .= " AND l.listing_type=?";
    $params[] = $typeFilter;
    $types  .= "s";
}
if ($statusFilter !== 'all') {
    $where  .= " AND l.status=?";
    $params[] = $statusFilter;
    $types  .= "s";
}

$listings = $db->fetchAll(
    "SELECT l.*, c.name AS category_name, s.name AS seller_name, s.department,
            (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image
     FROM listings l
     JOIN categories c ON l.category_id=c.id
     JOIN students s ON l.student_id=s.id
     {$where}
     ORDER BY l.created_at DESC
     LIMIT 100",
    $types ?: null, $params ?: null
);

$categories = $db->fetchAll("SELECT id,name FROM categories ORDER BY name");

$pageTitle = 'Listing Management';
$extraCSS  = ['admin.css'];
$extraJS   = ['admin.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-store" style="color:var(--color-accent);margin-right:8px;"></i>
        Listings
      </h1>
      <p class="page-subtitle"><?= count($listings) ?> listing<?= count($listings) !== 1 ? 's' : '' ?> found</p>
    </div>
  </div>

  <!-- Filter Bar -->
  <form method="GET" class="admin-filter-bar">
    <div class="data-table-search" style="flex:1;min-width:200px;">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" name="q" placeholder="Search title, seller..." value="<?= e($search) ?>">
    </div>
    <select name="cat">
      <option value="">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="type">
      <option value="">All Types</option>
      <option value="sell"   <?= $typeFilter === 'sell' ? 'selected' : '' ?>>Sell</option>
      <option value="rent"   <?= $typeFilter === 'rent' ? 'selected' : '' ?>>Rent</option>
      <option value="borrow" <?= $typeFilter === 'borrow' ? 'selected' : '' ?>>Borrow</option>
    </select>
    <select name="status">
      <option value="active"   <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      <option value="sold"     <?= $statusFilter === 'sold' ? 'selected' : '' ?>>Sold</option>
      <option value="deleted"  <?= $statusFilter === 'deleted' ? 'selected' : '' ?>>Deleted</option>
      <option value="all"      <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
    <a href="<?= APP_URL ?>/admin/listings.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>

  <div class="data-table-card">
    <div class="data-table-header">
      <div class="data-table-title"><i class="fa-solid fa-store"></i> All Listings</div>
      <div class="data-table-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="admin-table-search" placeholder="Quick filter...">
      </div>
    </div>
    <div class="table-wrapper" style="border:none;box-shadow:none;">
      <table>
        <thead>
          <tr>
            <th>Listing</th>
            <th>Category</th>
            <th>Seller</th>
            <th>Type</th>
            <th>Price</th>
            <th>Condition</th>
            <th>Views</th>
            <th>Status</th>
            <th>Created</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($listings)): ?>
            <tr><td colspan="10" style="text-align:center;padding:2rem;color:var(--color-muted);">No listings found.</td></tr>
          <?php else: ?>
            <?php foreach ($listings as $l): ?>
            <tr data-searchable>
              <td>
                <div class="student-table-avatar">
                  <?php if ($l['primary_image']): ?>
                    <img src="<?= UPLOAD_URL ?>listings/<?= e($l['primary_image']) ?>"
                         style="width:44px;height:44px;border-radius:8px;object-fit:cover;">
                  <?php else: ?>
                    <div class="student-table-img" style="border-radius:8px;width:44px;height:44px;">
                      <i class="fa-solid fa-image"></i>
                    </div>
                  <?php endif; ?>
                  <div class="student-table-info">
                    <div class="student-table-name"><?= e(truncate($l['title'], 30)) ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($l['category_name']) ?></td>
              <td>
                <div style="font-size:0.875rem;"><?= e($l['seller_name']) ?></div>
                <div style="font-size:0.75rem;color:var(--color-muted);"><?= e($l['department'] ?? '') ?></div>
              </td>
              <td><?= listing_type_badge($l['listing_type']) ?></td>
              <td style="font-weight:700;color:var(--color-primary);">
                <?php if ($l['listing_type'] === 'sell'): echo format_price($l['price']);
                elseif ($l['listing_type'] === 'rent'): echo format_price($l['rental_price_per_day']) . '/day';
                else: echo 'Free'; endif; ?>
              </td>
              <td><?= condition_badge($l['condition_type']) ?></td>
              <td style="color:var(--color-muted);"><?= $l['view_count'] ?></td>
              <td><?= status_badge($l['status']) ?></td>
              <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($l['created_at']) ?></td>
              <td>
                <div class="table-actions">
                  <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>"
                     class="action-btn action-btn-view" title="View">
                    <i class="fa-solid fa-eye"></i>
                  </a>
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
                       onclick="return confirm('Delete this listing?')">
                      <i class="fa-solid fa-trash"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
