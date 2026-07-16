<?php
/**
 * CampusCart – marketplace/edit.php
 * Create a new listing (sell / rent / borrow)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Listing.php';

require_student();
$studentId = current_student_id();

$listingModel = new Listing();
$categories   = $listingModel->getCategories();

$errors  = [];
$success = false;

$listingId = (int)($_GET['id'] ?? 0);
$listing = $listingModel->findById($listingId);

if (!$listing || $listing['student_id'] != $studentId) {
    set_flash('error', 'Unauthorized or listing not found.');
    redirect(APP_URL . '/student/my_listings.php');
}

$data = $listing;

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Refresh and try again.';
    } else {
        $data = [
            'student_id'           => $studentId,
            'title'                => trim($_POST['title']       ?? ''),
            'description'          => trim($_POST['description'] ?? ''),
            'category_id'          => (int)($_POST['category_id'] ?? 0),
            'listing_type'         => $_POST['listing_type']  ?? '',
            'condition_type'       => $_POST['condition_type'] ?? '',
            'price'                => !empty($_POST['price'])               ? (float)$_POST['price']               : null,
            'rental_price_per_day' => !empty($_POST['rental_price_per_day'])? (float)$_POST['rental_price_per_day']: null,
            'deposit_amount'       => !empty($_POST['deposit_amount'])      ? (float)$_POST['deposit_amount']      : null,
            'max_rental_days'      => !empty($_POST['max_rental_days'])     ? (int)$_POST['max_rental_days']       : null,
            'available_from'       => $_POST['available_from'] ?? null,
            'available_until'      => $_POST['available_until'] ?? null,
            'quantity'             => max(1, (int)($_POST['quantity'] ?? 1)),
            'pickup_location'      => trim($_POST['pickup_location'] ?? ''),
            'tags'                 => trim($_POST['tags'] ?? ''),
        ];

        // Validation
        if (empty($data['title']))          $errors[] = 'Title is required.';
        if (strlen($data['title']) < 3)     $errors[] = 'Title must be at least 3 characters.';
        if (strlen($data['title']) > 200)   $errors[] = 'Title must be under 200 characters.';
        if (empty($data['description']))    $errors[] = 'Description is required.';
        if ($data['category_id'] <= 0)      $errors[] = 'Please select a category.';
        if (!in_array($data['listing_type'], ['sell','rent','borrow'])) $errors[] = 'Invalid listing type.';
        if (empty($data['condition_type'])) $errors[] = 'Condition is required.';

        if ($data['listing_type'] === 'sell' && !$data['price']) {
            $errors[] = 'Selling price is required.';
        }
        if ($data['listing_type'] === 'rent' && !$data['rental_price_per_day']) {
            $errors[] = 'Rental price per day is required.';
        }

        // Handle image uploads
        $uploadedImages = [];
        if (!empty($_FILES['images']['name'][0])) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $maxSize      = 5 * 1024 * 1024; // 5MB
            $uploadDir    = UPLOAD_DIR . 'listings/';

            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if (empty($tmpName) || !is_uploaded_file($tmpName)) continue;
                if (count($uploadedImages) >= 5) break;

                $fileType = mime_content_type($tmpName);
                $fileSize = $_FILES['images']['size'][$i];

                if (!in_array($fileType, $allowedTypes)) {
                    $errors[] = 'Only JPG, PNG, WEBP, GIF images allowed.';
                    break;
                }
                if ($fileSize > $maxSize) {
                    $errors[] = 'Each image must be under 5MB.';
                    break;
                }

                $ext      = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                $filename = uniqid('listing_') . '.' . $ext;
                if (move_uploaded_file($tmpName, $uploadDir . $filename)) {
                    $uploadedImages[] = $filename;
                }
            }
        }

        if (empty($errors)) {
            $updated = $listingModel->update($listingId, $studentId, $data);
            if ($updated) {
                foreach ($uploadedImages as $index => $img) {
                    // For now, just add new images, ideally we should handle deletion too but this is a quick fix
                    $listingModel->addImage($listingId, $img, false, $index); 
                }
                set_flash('success', 'Listing updated successfully!');
                redirect(APP_URL . '/marketplace/listing.php?id=' . $listingId);
            } else {
                $errors[] = 'Failed to update listing. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Listing';
$extraCSS  = ['marketplace.css'];
$extraJS   = ['listing.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-pen" style="color:var(--color-accent);margin-right:8px;"></i>
        Create New Listing
      </h1>
      <p class="page-subtitle">Update your listing details.</p>
    </div>
    <a href="<?= APP_URL ?>/marketplace/index.php" class="btn btn-ghost">
      <i class="fa-solid fa-arrow-left"></i> Back to Marketplace
    </a>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <i class="fa-solid fa-circle-xmark"></i>
      <div><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div>
    </div>
  <?php endif; ?>

  <div class="create-listing-layout">
    <div class="listing-form-card">
      <form method="POST" enctype="multipart/form-data" id="listing-form" novalidate>
        <?= csrf_field() ?>

        <!-- Section 1: Listing Type -->
        <div class="listing-form-section">
          <div class="listing-form-section-title">
            <i class="fa-solid fa-tag"></i> Listing Type
          </div>
          <div class="type-selector">
            <div class="type-option">
              <input type="radio" id="type-sell" name="listing_type" value="sell"
                     <?= ($data['listing_type'] ?? 'sell') === 'sell' ? 'checked' : '' ?>>
              <label class="type-option-label" for="type-sell">
                <span class="type-option-icon type-sell-icon"><i class="fa-solid fa-tags"></i></span>
                <span class="type-option-name">Sell</span>
                <span class="type-option-desc">One-time sale</span>
              </label>
            </div>
            <div class="type-option">
              <input type="radio" id="type-rent" name="listing_type" value="rent"
                     <?= ($data['listing_type'] ?? '') === 'rent' ? 'checked' : '' ?>>
              <label class="type-option-label" for="type-rent">
                <span class="type-option-icon type-rent-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                <span class="type-option-name">Rent</span>
                <span class="type-option-desc">Charge per day</span>
              </label>
            </div>
            <div class="type-option">
              <input type="radio" id="type-borrow" name="listing_type" value="borrow"
                     <?= ($data['listing_type'] ?? '') === 'borrow' ? 'checked' : '' ?>>
              <label class="type-option-label" for="type-borrow">
                <span class="type-option-icon type-borrow-icon"><i class="fa-solid fa-handshake"></i></span>
                <span class="type-option-name">Lend</span>
                <span class="type-option-desc">Free borrowing</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Section 2: Basic Info -->
        <div class="listing-form-section">
          <div class="listing-form-section-title">
            <i class="fa-solid fa-circle-info"></i> Basic Information
          </div>

          <div class="form-group">
            <label class="form-label" for="title">
              Item Title <span class="required">*</span>
              <span style="float:right;font-size:0.75rem;color:var(--color-muted);">
                <span id="title-count">0</span>/200
              </span>
            </label>
            <input type="text" id="title" name="title" class="form-control" required
                   placeholder="e.g. Engineering Mathematics Textbook – Kreyszig 10th Ed"
                   maxlength="200"
                   data-max-chars="200" data-counter-el="title-count"
                   value="<?= e($data['title'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label class="form-label" for="description">
              Description <span class="required">*</span>
              <span style="float:right;font-size:0.75rem;color:var(--color-muted);">
                <span id="desc-count">0</span>/2000
              </span>
            </label>
            <textarea id="description" name="description" class="form-control" rows="5" required
                      placeholder="Describe your item in detail – condition, edition, included accessories, reason for selling, etc."
                      maxlength="2000"
                      data-max-chars="2000" data-counter-el="desc-count"><?= e($data['description'] ?? '') ?></textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="category_id">Category <span class="required">*</span></label>
              <select id="category_id" name="category_id" class="form-control" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>"
                          <?= ($data['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="condition_type">Condition <span class="required">*</span></label>
              <select id="condition_type" name="condition_type" class="form-control" required>
                <option value="">Select Condition</option>
                <?php foreach (['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'] as $v => $l): ?>
                  <option value="<?= $v ?>" <?= ($data['condition_type'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="quantity">Quantity</label>
              <input type="number" id="quantity" name="quantity" class="form-control"
                     min="1" max="99" value="<?= e($data['quantity'] ?? 1) ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="pickup_location">Pickup Location</label>
              <input type="text" id="pickup_location" name="pickup_location" class="form-control"
                     placeholder="e.g. Block A, Gate 2, Hostel 5"
                     value="<?= e($data['pickup_location'] ?? '') ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="tags">Tags (comma separated)</label>
            <input type="text" id="tags" name="tags" class="form-control"
                   placeholder="e.g. textbook, semester 3, CSE, calculus"
                   value="<?= e($data['tags'] ?? '') ?>">
          </div>
        </div>

        <!-- Section 3: Pricing (conditional) -->
        <div class="listing-form-section">
          <div class="listing-form-section-title">
            <i class="fa-solid fa-indian-rupee-sign"></i> Pricing Details
          </div>

          <!-- SELL fields -->
          <div id="price-fields-sell" class="price-fields-sell">
            <div class="form-group">
              <label class="form-label" for="price">
                Selling Price (₹) <span class="required">*</span>
              </label>
              <input type="number" id="price" name="price" class="form-control"
                     placeholder="e.g. 250" min="0" step="0.01"
                     value="<?= e($data['price'] ?? '') ?>">
              <div class="form-hint">Enter 0 if you want to give it away for free.</div>
            </div>
          </div>

          <!-- RENT fields -->
          <div id="price-fields-rent" class="price-fields-rent">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="rental_price_per_day">
                  Price per Day (₹) <span class="required">*</span>
                </label>
                <input type="number" id="rental_price_per_day" name="rental_price_per_day"
                       class="form-control" placeholder="e.g. 50" min="0" step="0.01"
                       value="<?= e($data['rental_price_per_day'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="deposit_amount">Security Deposit (₹)</label>
                <input type="number" id="deposit_amount" name="deposit_amount"
                       class="form-control" placeholder="e.g. 500" min="0" step="0.01"
                       value="<?= e($data['deposit_amount'] ?? '') ?>">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="max_rental_days">Max Rental Days</label>
                <input type="number" id="max_rental_days" name="max_rental_days"
                       class="form-control" placeholder="e.g. 30" min="1"
                       value="<?= e($data['max_rental_days'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="available_from">Available From</label>
                <input type="date" id="available_from" name="available_from" class="form-control"
                       value="<?= e($data['available_from'] ?? '') ?>">
              </div>
            </div>
          </div>

          <!-- BORROW fields -->
          <div id="price-fields-borrow" class="price-fields-borrow">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="available_from_b">Available From</label>
                <input type="date" id="available_from_b" name="available_from" class="form-control"
                       value="<?= e($data['available_from'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="available_until">Available Until</label>
                <input type="date" id="available_until" name="available_until" class="form-control"
                       value="<?= e($data['available_until'] ?? '') ?>">
              </div>
            </div>
            <div class="alert alert-info" style="font-size:0.875rem;">
              <i class="fa-solid fa-circle-info"></i>
              Borrow listings are free. You are lending your item without charging anything.
            </div>
          </div>
        </div>

        <!-- Section 4: Images -->
        <div class="listing-form-section">
          <div class="listing-form-section-title">
            <i class="fa-solid fa-images"></i> Photos
            <span style="font-size:0.75rem;font-weight:400;color:var(--color-muted);">Up to 5 images</span>
          </div>

          <div id="upload-zone" class="upload-zone">
            <div class="upload-zone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
            <div class="upload-zone-title">Click to upload images or drag &amp; drop</div>
            <div class="upload-zone-sub">JPG, PNG, WEBP up to 5MB each</div>
          </div>
          <input type="file" id="image-input" name="images[]" multiple accept="image/*" style="display:none;">

          <div id="image-preview-grid" class="image-preview-grid" style="margin-top:1rem;"></div>
        </div>

        <!-- Submit -->
        <div class="listing-form-section" style="border-bottom:none;">
          <button type="submit" class="btn btn-primary" style="width:100%;padding:1rem;font-size:1rem;font-weight:700;">
            <i class="fa-solid fa-rocket"></i>
            Publish Listing
          </button>
          <div class="form-hint" style="text-align:center;margin-top:0.75rem;">
            Your listing will be visible to all students on the marketplace immediately.
          </div>
        </div>

      </form>
    </div>

    <!-- Preview Sidebar -->
    <div class="listing-preview-sticky">
      <div class="card" style="padding:1.5rem;">
        <div class="section-title" style="margin-bottom:1rem;">
          <i class="fa-solid fa-eye"></i> Live Preview
        </div>
        <div class="listing-card" style="border:1px solid var(--color-border);pointer-events:none;">
          <div class="listing-card-image" style="height:160px;background:var(--color-light-green);display:flex;align-items:center;justify-content:center;">
            <i class="fa-solid fa-image" style="font-size:2.5rem;color:var(--color-secondary);opacity:0.5;"></i>
          </div>
          <div class="listing-card-body">
            <div class="listing-card-category">
              <i class="fa-solid fa-tag"></i> Category
            </div>
            <div class="listing-card-title" id="preview-title" style="color:var(--color-text);">
              Your Listing Title
            </div>
            <div class="listing-card-price" id="preview-price">₹0.00</div>
          </div>
        </div>

        <div style="margin-top:1rem;font-size:0.8rem;color:var(--color-muted);">
          <div style="margin-bottom:8px;"><i class="fa-solid fa-circle-check" style="color:var(--color-success);"></i> Fill in the details to see a preview</div>
          <div style="margin-bottom:8px;"><i class="fa-solid fa-circle-check" style="color:var(--color-success);"></i> Add images for better visibility</div>
          <div><i class="fa-solid fa-circle-check" style="color:var(--color-success);"></i> Listings go live immediately</div>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
