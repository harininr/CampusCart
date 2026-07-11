<?php
/**
 * CampusCart – marketplace/listing.php
 * Single listing detail page
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/Transaction.php';
require_once __DIR__ . '/../classes/Review.php';
require_once __DIR__ . '/../classes/Notification.php';

require_student();
$studentId = current_student_id();

$listingId = (int)($_GET['id'] ?? 0);
if ($listingId <= 0) redirect(APP_URL . '/marketplace/index.php');

$listingModel = new Listing();
$listing      = $listingModel->findById($listingId);

if (!$listing || $listing['status'] === 'deleted') {
    set_flash('error', 'Listing not found or has been removed.');
    redirect(APP_URL . '/marketplace/index.php');
}

// Increment view count
$db = Database::getInstance();
$db->query("UPDATE listings SET view_count=view_count+1 WHERE id=?", "i", [$listingId]);

// Get images
$images = $db->fetchAll("SELECT filename, is_primary FROM listing_images WHERE listing_id=? ORDER BY is_primary DESC, id ASC", "i", [$listingId]);

// Get seller info
$seller = $db->fetchOne("SELECT id,name,email,department,year,profile_picture,average_rating,total_reviews,is_active FROM students WHERE id=?", "i", [$listing['student_id']]);

// Get reviews for seller
$reviewModel  = new Review();
$reviews      = $reviewModel->getForUser($listing['student_id']);

// Check if current user has an existing request for this listing
$existingRequest = $db->fetchOne(
    "SELECT id, status FROM transactions WHERE listing_id=? AND buyer_id=? AND status IN ('pending','accepted')",
    "ii", [$listingId, $studentId]
);

// Is it wishlisted?
$isWishlisted = is_wishlisted($studentId, $listingId);

// Related listings
$related = $db->fetchAll(
    "SELECT l.id, l.title, l.listing_type, l.price, l.rental_price_per_day,
            (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image
     FROM listings l
     WHERE l.category_id=? AND l.id!=? AND l.status='active'
     LIMIT 4",
    "ii", [$listing['category_id'], $listingId]
);

// Handle review submit
$reviewErrors = [];
if (is_post() && isset($_POST['submit_review'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $reviewErrors[] = 'Invalid token.';
    } else {
        $rating  = (int)($_POST['rating']  ?? 0);
        $comment = trim($_POST['comment']  ?? '');
        $txnId   = (int)($_POST['txn_id']  ?? 0);

        if ($rating < 1 || $rating > 5) { $reviewErrors[] = 'Please select a rating (1-5 stars).'; }
        if (strlen($comment) < 10)       { $reviewErrors[] = 'Review must be at least 10 characters.'; }

        if (empty($reviewErrors)) {
            $existing = $reviewModel->findByTxn($txnId);
            if ($existing) {
                $reviewErrors[] = 'You already reviewed this transaction.';
            } else {
                $result = $reviewModel->create([
                    'transaction_id' => $txnId,
                    'reviewer_id'    => $studentId,
                    'seller_id'      => $listing['student_id'],
                    'listing_id'     => $listingId,
                    'rating'         => $rating,
                    'comment'        => $comment,
                ]);
                if ($result) {
                    set_flash('success', 'Review submitted. Thank you!');
                    redirect(APP_URL . '/marketplace/listing.php?id=' . $listingId);
                } else {
                    $reviewErrors[] = 'Failed to submit review.';
                }
            }
        }
    }
}

// Get completed transaction (for review form)
$completedTxn = $db->fetchOne(
    "SELECT t.id FROM transactions t
     LEFT JOIN reviews r ON r.transaction_id=t.id
     WHERE t.listing_id=? AND t.buyer_id=? AND t.status='completed' AND r.id IS NULL
     LIMIT 1",
    "ii", [$listingId, $studentId]
);

$pageTitle = e($listing['title']);
$extraCSS  = ['marketplace.css'];
$extraJS   = ['marketplace.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">

  <!-- Breadcrumb -->
  <nav style="font-size:0.85rem;color:var(--color-muted);margin-bottom:var(--space-5);">
    <a href="<?= APP_URL ?>/marketplace/index.php" style="color:var(--color-primary);">Marketplace</a>
    <i class="fa-solid fa-chevron-right" style="margin:0 8px;font-size:11px;"></i>
    <a href="?<?= query_string(['category_id' => $listing['category_id']]) ?>" style="color:var(--color-primary);">
      <?= e($listing['category_name']) ?>
    </a>
    <i class="fa-solid fa-chevron-right" style="margin:0 8px;font-size:11px;"></i>
    <span><?= e(truncate($listing['title'], 40)) ?></span>
  </nav>

  <div class="listing-detail-layout">

    <!-- Left: Gallery + Description + Reviews -->
    <div>
      <!-- Gallery -->
      <div class="listing-gallery">
        <div class="gallery-main">
          <?php $mainImgFile = !empty($images) ? $images[0]['filename'] : null; ?>
          <img id="gallery-main-img"
               src="<?= $mainImgFile ? UPLOAD_URL . 'listings/' . e($mainImgFile) : APP_URL . '/assets/images/no-image.png' ?>"
               alt="<?= e($listing['title']) ?>">
        </div>
        <?php if (count($images) > 1): ?>
          <div class="gallery-thumbs">
            <?php foreach ($images as $i => $img): ?>
              <div class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>">
                <img src="<?= UPLOAD_URL ?>listings/<?= e($img['filename']) ?>"
                     alt="Image <?= $i + 1 ?>">
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Info Section -->
      <div class="listing-info-section" style="margin-top:var(--space-6);">
        <div class="listing-title-section">
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:var(--space-3);">
            <?= listing_type_badge($listing['listing_type']) ?>
            <?= condition_badge($listing['condition_type']) ?>
            <?= status_badge($listing['status']) ?>
          </div>
          <h1 class="listing-detail-title"><?= e($listing['title']) ?></h1>

          <div class="listing-detail-price">
            <?php if ($listing['listing_type'] === 'sell' && $listing['price'] !== null): ?>
              <?= format_price($listing['price']) ?>
            <?php elseif ($listing['listing_type'] === 'rent' && $listing['rental_price_per_day']): ?>
              <?= format_price($listing['rental_price_per_day']) ?>
              <span class="price-suffix">/day</span>
              <?php if ($listing['deposit_amount']): ?>
                <span style="font-size:0.875rem;color:var(--color-muted);font-weight:400;margin-left:1rem;">
                  + <?= format_price($listing['deposit_amount']) ?> deposit
                </span>
              <?php endif; ?>
            <?php else: ?>
              <span style="color:var(--color-success);font-size:1.5rem;">Free Borrow</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Meta Row -->
        <div class="listing-meta-row">
          <div class="listing-meta-item">
            <i class="fa-solid fa-tag"></i>
            <span><?= e($listing['category_name']) ?></span>
          </div>
          <div class="listing-meta-item">
            <i class="fa-solid fa-star-half-stroke"></i>
            <strong><?= ucfirst(str_replace('_', ' ', $listing['condition_type'])) ?></strong>
          </div>
          <?php if ($listing['quantity']): ?>
          <div class="listing-meta-item">
            <i class="fa-solid fa-boxes-stacked"></i>
            <span>Qty: <strong><?= $listing['quantity'] ?></strong></span>
          </div>
          <?php endif; ?>
          <?php if ($listing['pickup_location']): ?>
          <div class="listing-meta-item">
            <i class="fa-solid fa-location-dot"></i>
            <span><?= e($listing['pickup_location']) ?></span>
          </div>
          <?php endif; ?>
          <div class="listing-meta-item">
            <i class="fa-solid fa-eye"></i>
            <span><?= $listing['view_count'] ?> views</span>
          </div>
          <div class="listing-meta-item">
            <i class="fa-solid fa-clock"></i>
            <span>Posted <?= time_ago($listing['created_at']) ?></span>
          </div>
        </div>

        <?php if ($listing['tags']): ?>
          <div style="margin-bottom:var(--space-4);">
            <?php foreach (explode(',', $listing['tags']) as $tag): ?>
              <span class="badge badge-secondary" style="margin:2px;"><?= e(trim($tag)) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Description -->
        <div style="padding:var(--space-4) 0;">
          <div style="font-size:var(--font-size-sm);font-weight:700;color:var(--color-primary);margin-bottom:var(--space-3);">
            <i class="fa-solid fa-file-text"></i> Description
          </div>
          <div style="font-size:var(--font-size-sm);color:var(--color-text);line-height:1.8;white-space:pre-wrap;">
            <?= nl2br(e($listing['description'])) ?>
          </div>
        </div>
      </div>



    </div>

    <!-- Right: Action Card -->
      <div class="listing-action-card" id="request">
        <div class="listing-action-price">
          <?php if ($listing['listing_type'] === 'sell'): ?>
            <?= format_price($listing['price']) ?>
          <?php elseif ($listing['listing_type'] === 'rent'): ?>
            <?= format_price($listing['rental_price_per_day']) ?><small>/day</small>
          <?php else: ?>
            <span style="color:var(--color-success);">Free</span>
          <?php endif; ?>
        </div>

        <?php if ($listing['student_id'] == $studentId): ?>
          <!-- Owner view -->
          <div class="alert alert-info" style="font-size:0.875rem;">
            <i class="fa-solid fa-circle-info"></i> This is your listing.
          </div>
          <a href="<?= APP_URL ?>/marketplace/edit.php?id=<?= $listingId ?>" class="btn btn-primary" style="width:100%;margin-bottom:0.75rem;">
            <i class="fa-solid fa-pen"></i> Edit Listing
          </a>
          <a href="<?= APP_URL ?>/api/listing_delete.php?id=<?= $listingId ?>&csrf=<?= csrf_token() ?>"
             class="btn btn-outline" style="width:100%;"
             onclick="return confirm('Delete this listing permanently?')">
            <i class="fa-solid fa-trash"></i> Delete Listing
          </a>

        <?php elseif ($listing['status'] !== 'active'): ?>
          <div class="alert alert-warning">
            <i class="fa-solid fa-triangle-exclamation"></i>
            This listing is no longer available.
          </div>

        <?php elseif ($existingRequest): ?>
          <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            You have a <strong><?= $existingRequest['status'] ?></strong> request for this item.
          </div>

        <?php else: ?>
          <!-- Request Forms -->
          <?php if ($listing['listing_type'] === 'sell'): ?>
            <form method="POST" action="<?= APP_URL ?>/api/request.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="create">
              <input type="hidden" name="listing_id" value="<?= $listingId ?>">
              <input type="hidden" name="transaction_type" value="sell">
              <input type="hidden" name="amount" value="<?= $listing['price'] ?>">
              <div class="form-group">
                <label class="action-form-label">Message to Seller (optional)</label>
                <textarea name="message" class="form-control" rows="3"
                          placeholder="Introduce yourself and ask any questions..."></textarea>
              </div>
              <div class="action-cta-buttons">
                <button type="submit" class="cta-main-btn buy-btn">
                  <i class="fa-solid fa-bag-shopping"></i>
                  Request to Buy
                </button>
              </div>
            </form>

          <?php elseif ($listing['listing_type'] === 'rent'): ?>
            <form method="POST" action="<?= APP_URL ?>/api/request.php" id="rent-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="create">
              <input type="hidden" name="listing_id" value="<?= $listingId ?>">
              <input type="hidden" name="transaction_type" value="rent">
              <input type="hidden" id="rent-days-hidden" name="rent_days" value="1">
              <input type="hidden" id="rent-amount-hidden" name="amount" value="<?= $listing['rental_price_per_day'] ?>">
              <input type="hidden" id="rent-daily-rate" value="<?= $listing['rental_price_per_day'] ?>">
              <div class="form-row">
                <div class="form-group" style="margin-bottom:0;">
                  <label class="action-form-label">Start Date</label>
                  <input type="date" id="rent-start" name="rent_start" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                  <label class="action-form-label">End Date</label>
                  <input type="date" id="rent-end" name="rent_end" class="form-control" required>
                </div>
              </div>
              <div style="background:var(--color-light-green);border-radius:var(--radius-lg);padding:var(--space-3);margin:var(--space-3) 0;font-size:0.875rem;">
                <div style="display:flex;justify-content:space-between;">
                  <span>Duration:</span>
                  <strong id="rent-total-days">1 day(s)</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:4px;">
                  <span>Total Cost:</span>
                  <strong id="rent-total-cost" style="color:var(--color-primary);"><?= format_price($listing['rental_price_per_day']) ?></strong>
                </div>
              </div>
              <div class="form-group">
                <label class="action-form-label">Message</label>
                <textarea name="message" class="form-control" rows="2" placeholder="Any special notes..."></textarea>
              </div>
              <button type="submit" class="cta-main-btn rent-btn">
                <i class="fa-solid fa-clock"></i> Request to Rent
              </button>
            </form>

          <?php else: /* borrow */ ?>
            <form method="POST" action="<?= APP_URL ?>/api/request.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="create">
              <input type="hidden" name="listing_id" value="<?= $listingId ?>">
              <input type="hidden" name="transaction_type" value="borrow">
              <input type="hidden" name="amount" value="0">
              <?php if ($listing['available_from'] || $listing['available_until']): ?>
              <div style="font-size:0.8rem;color:var(--color-muted);margin-bottom:var(--space-3);">
                <i class="fa-solid fa-calendar"></i>
                Available:
                <?= $listing['available_from'] ? format_date($listing['available_from']) : 'Anytime' ?>
                <?php if ($listing['available_until']): ?> – <?= format_date($listing['available_until']) ?><?php endif; ?>
              </div>
              <?php endif; ?>
              <div class="form-group">
                <label class="action-form-label">Message to Owner</label>
                <textarea name="message" class="form-control" rows="3"
                          placeholder="Explain why you need it and how long you need it..."></textarea>
              </div>
              <button type="submit" class="cta-main-btn borrow-btn">
                <i class="fa-solid fa-handshake"></i> Request to Borrow
              </button>
            </form>
          <?php endif; ?>
        <?php endif; ?>

        <!-- Wishlist button -->
        <?php if ($listing['student_id'] != $studentId): ?>
          <button class="wishlist-btn <?= $isWishlisted ? 'wishlisted' : '' ?> btn btn-outline"
                  style="width:100%;margin-top:0.75rem;position:static;height:auto;"
                  data-listing-id="<?= $listingId ?>">
            <i class="fa-<?= $isWishlisted ? 'solid' : 'regular' ?> fa-heart"></i>
            <?= $isWishlisted ? 'Saved to Wishlist' : 'Add to Wishlist' ?>
          </button>
        <?php endif; ?>

        <!-- Seller Profile -->
        <div class="seller-profile-card">
          <div class="seller-profile-header">
            <img src="<?= student_avatar($seller) ?>" alt="Seller" class="seller-profile-avatar" style="width:48px;height:48px;border-radius:50%;object-fit:cover;">
            <div>
              <div class="seller-profile-name"><?= e($seller['name'] ?? 'Unknown') ?></div>
              <div class="seller-profile-dept"><?= e($seller['department'] ?? '') ?> &bull; <?= e($seller['year'] ?? '') ?></div>
            </div>
          </div>

        </div>
      </div>

  </div>

  <!-- Related Listings -->
  <?php if (!empty($related)): ?>
    <div style="margin-top: var(--space-10);">
      <div class="section-title" style="margin-bottom: var(--space-5);">
        <i class="fa-solid fa-layer-group"></i> More from <?= e($listing['category_name']) ?>
      </div>
      <div class="listing-grid" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));">
        <?php foreach ($related as $rel): ?>
          <div class="listing-card">
            <div class="listing-card-image">
              <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $rel['id'] ?>">
                <?php if ($rel['primary_image']): ?>
                  <img src="<?= UPLOAD_URL ?>listings/<?= e($rel['primary_image']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="listing-card-image-placeholder"><i class="fa-solid fa-image"></i></div>
                <?php endif; ?>
              </a>
              <div class="listing-card-badges"><?= listing_type_badge($rel['listing_type']) ?></div>
            </div>
            <div class="listing-card-body">
              <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $rel['id'] ?>" class="listing-card-title" style="text-decoration:none;color:inherit;">
                <?= e(truncate($rel['title'], 45)) ?>
              </a>
              <div class="listing-card-price">
                <?= $rel['price'] ? format_price($rel['price']) : ($rel['rental_price_per_day'] ? format_price($rel['rental_price_per_day']) . '/day' : 'Free') ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>

<?php
$inlineScript = "
function hoverStar(n) {
  document.querySelectorAll('#star-input i').forEach((star, i) => {
    star.className = i < n ? 'fa-solid fa-star' : 'fa-regular fa-star';
    star.style.color = i < n ? '#F59E0B' : '#D1FAE5';
  });
}
function resetStars() {
  const val = parseInt(document.getElementById('rating-val').value) || 0;
  hoverStar(val);
}
function selectStar(n) {
  document.getElementById('rating-val').value = n;
  hoverStar(n);
}
";
require_once __DIR__ . '/../includes/footer.php';
?>
