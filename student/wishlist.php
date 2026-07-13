<?php
/**
 * CampusCart – student/wishlist.php
 * Student Wishlist
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';

require_student();
$studentId = current_student_id();
$db        = Database::getInstance();

$wishlist = $db->fetchAll(
    "SELECT l.*, c.name AS category_name, c.icon AS category_icon,
            s.name AS seller_name, s.department AS seller_dept,
            (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image
     FROM wishlist w
     JOIN listings l ON w.listing_id=l.id
     JOIN categories c ON l.category_id=c.id
     JOIN students s ON l.student_id=s.id
     WHERE w.student_id=?
     ORDER BY w.created_at DESC",
    "i", [$studentId]
);

$pageTitle = 'My Wishlist';
$extraCSS  = ['marketplace.css'];
$extraJS   = ['marketplace.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-heart" style="color:var(--color-accent);margin-right:8px;"></i>
        My Wishlist
      </h1>
      <p class="page-subtitle"><?= count($wishlist) ?> saved item<?= count($wishlist) !== 1 ? 's' : '' ?></p>
    </div>
    <a href="<?= APP_URL ?>/marketplace/index.php" class="btn btn-primary">
      <i class="fa-solid fa-store"></i> Browse More
    </a>
  </div>

  <?php if (empty($wishlist)): ?>
    <div class="empty-state card" style="padding:3rem;">
      <div class="empty-state-icon"><i class="fa-solid fa-heart"></i></div>
      <h3>Your wishlist is empty</h3>
      <p>Browse the marketplace and tap the heart icon to save items here.</p>
      <a href="<?= APP_URL ?>/marketplace/index.php" class="btn btn-primary" style="margin-top:1rem;">
        <i class="fa-solid fa-store"></i> Browse Marketplace
      </a>
    </div>
  <?php else: ?>
    <div class="listing-grid">
      <?php foreach ($wishlist as $l): ?>
      <div class="listing-card">
        <div class="listing-card-image">
          <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>">
            <?php if ($l['primary_image']): ?>
              <img src="<?= UPLOAD_URL ?>listings/<?= e($l['primary_image']) ?>" loading="lazy">
            <?php else: ?>
              <div class="listing-card-image-placeholder">
                <i class="fa-solid <?= e($l['category_icon']) ?>"></i>
              </div>
            <?php endif; ?>
          </a>
          <div class="listing-card-badges">
            <?= listing_type_badge($l['listing_type']) ?>
            <?= status_badge($l['status']) ?>
          </div>
          <button class="wishlist-btn wishlisted" data-listing-id="<?= $l['id'] ?>">
            <i class="fa-solid fa-heart"></i>
          </button>
        </div>
        <div class="listing-card-body">
          <div class="listing-card-category">
            <i class="fa-solid <?= e($l['category_icon']) ?>"></i>
            <?= e($l['category_name']) ?>
          </div>
          <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>"
             class="listing-card-title" style="text-decoration:none;color:inherit;">
            <?= e($l['title']) ?>
          </a>
          <div class="listing-card-price">
            <?= $l['price'] ? format_price($l['price']) : ($l['rental_price_per_day'] ? format_price($l['rental_price_per_day']) . '/day' : 'Free') ?>
          </div>
          <div class="listing-card-seller">
            <div class="seller-avatar" style="display:flex;align-items:center;justify-content:center;background:var(--color-light-green);color:var(--color-secondary);font-size:12px;font-weight:700;">
              <?= strtoupper(substr($l['seller_name'], 0, 1)) ?>
            </div>
            <div class="seller-info">
              <div class="seller-name"><?= e($l['seller_name']) ?></div>
              <div class="seller-dept"><?= e($l['seller_dept'] ?? '') ?></div>
            </div>
          </div>
        </div>
        <div class="listing-card-footer">
          <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>"
             class="btn btn-primary btn-sm" style="flex:1;">
            <i class="fa-solid fa-eye"></i> View
          </a>

        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
