<?php
/**
 * CampusCart – marketplace/index.php
 * Main marketplace browse page with filters, search, pagination
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/User.php';

require_student();

$listingModel = new Listing();
$studentId    = current_student_id();

// Get filters from URL
$filters = [
    'category_id'   => !empty($_GET['category_id'])  ? (int)$_GET['category_id']  : 0,
    'listing_type'  => !empty($_GET['listing_type'])  ? $_GET['listing_type']  : '',
    'condition_type'=> !empty($_GET['condition'])      ? $_GET['condition']      : '',
    'min_price'     => !empty($_GET['min_price'])      ? (float)$_GET['min_price'] : 0,
    'max_price'     => !empty($_GET['max_price'])      ? (float)$_GET['max_price'] : 0,
    'search'        => !empty($_GET['q'])              ? trim($_GET['q'])         : '',
    'sort'          => !empty($_GET['sort'])           ? $_GET['sort']            : 'newest',
    'exclude_student'=> 0, // Show all listings including own (can buy from self = weird, but keep it simple)
];

$page      = max(1, (int)($_GET['page'] ?? 1));
$listings  = $listingModel->getListings($filters, $page);
$total     = $listingModel->countListings($filters);
$pagination = paginate($total, ITEMS_PER_PAGE, $page);
$categories = $listingModel->getCategories();

// Wishlist check
$db = Database::getInstance();
$wishlistedIds = [];
$wRows = $db->fetchAll("SELECT listing_id FROM wishlist WHERE student_id=?", "i", [$studentId]);
foreach ($wRows as $w) $wishlistedIds[] = $w['listing_id'];

$pageTitle = 'Marketplace';
$extraCSS  = ['marketplace.css'];
$extraJS   = ['marketplace.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">

  <!-- Hero / Search Banner -->
  <div class="marketplace-hero">
    <div class="hero-content">
      <h1>Campus <span>Marketplace</span></h1>
      <p>Buy, sell, rent and borrow from fellow students on your campus.</p>

      <div class="hero-search-wrapper">
        <i class="fa-solid fa-magnifying-glass hero-search-icon"></i>
        <input type="text" class="hero-search-input" id="marketplace-search"
               placeholder="Search items, categories, sellers..."
               value="<?= e($filters['search']) ?>" autocomplete="off">
        <button class="hero-search-btn" onclick="SearchSuggestions.submitSearch()">
          <i class="fa-solid fa-arrow-right"></i>
        </button>
        <div id="search-suggestions" class="search-suggestions"></div>
      </div>

      <div class="hero-stats">
        <div class="hero-stat">
          <span class="hero-stat-number"><?= $total ?></span>
          <span class="hero-stat-label"><?= $filters['search'] || $filters['category_id'] ? 'Results' : 'Active Listings' ?></span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-number"><?= count($categories) ?></span>
          <span class="hero-stat-label">Categories</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-number">
            <?= $db->fetchValue("SELECT COUNT(*) FROM students WHERE is_active=1") ?>
          </span>
          <span class="hero-stat-label">Active Students</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Category Chips -->
  <div class="categories-strip">
    <div class="categories-strip-title">
      <i class="fa-solid fa-tags"></i> Categories
    </div>
    <div class="categories-scroll">
      <a href="?<?= query_string(['category_id' => ''], ['page']) ?>"
         class="category-chip <?= !$filters['category_id'] ? 'active' : '' ?>">
        <i class="fa-solid fa-th-large"></i> All Categories
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="?<?= query_string(['category_id' => $cat['id']], ['page']) ?>"
           class="category-chip <?= $filters['category_id'] == $cat['id'] ? 'active' : '' ?>">
          <i class="fa-solid <?= e($cat['icon']) ?>"></i>
          <?= e($cat['name']) ?>
          <?php if ($cat['listing_count'] > 0): ?>
            <span class="badge badge-secondary" style="font-size:10px;"><?= $cat['listing_count'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="marketplace-layout">

    <!-- Filter Sidebar -->
    <aside class="filter-sidebar">

      <!-- Listing Type -->
      <div class="filter-section">
        <div class="filter-title"><i class="fa-solid fa-filter"></i> Listing Type</div>
        <form id="filter-form" method="GET">
          <?php if ($filters['search']): ?>
            <input type="hidden" name="q" value="<?= e($filters['search']) ?>">
          <?php endif; ?>
          <?php if ($filters['category_id']): ?>
            <input type="hidden" name="category_id" value="<?= $filters['category_id'] ?>">
          <?php endif; ?>

          <?php foreach (['sell' => 'For Sale', 'rent' => 'For Rent', 'borrow' => 'Borrow'] as $val => $label): ?>
            <label class="filter-option">
              <input type="radio" name="listing_type" value="<?= $val ?>"
                     <?= $filters['listing_type'] === $val ? 'checked' : '' ?>>
              <span><?= $label ?></span>
            </label>
          <?php endforeach; ?>
          <?php if ($filters['listing_type']): ?>
            <label class="filter-option">
              <input type="radio" name="listing_type" value="">
              <span style="color:var(--color-muted);">All Types</span>
            </label>
          <?php endif; ?>
        </form>
      </div>

      <!-- Condition -->
      <div class="filter-section">
        <div class="filter-title"><i class="fa-solid fa-star-half-stroke"></i> Condition</div>
        <?php foreach (['new' => 'New','like_new' => 'Like New','good' => 'Good','fair' => 'Fair','poor' => 'Poor'] as $val => $label): ?>
          <label class="filter-option">
            <input type="radio" name="condition" value="<?= $val ?>" form="filter-form"
                   <?= $filters['condition_type'] === $val ? 'checked' : '' ?>>
            <span><?= $label ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <!-- Price Range -->
      <div class="filter-section">
        <div class="filter-title"><i class="fa-solid fa-indian-rupee-sign"></i> Price Range</div>
        <div class="price-range">
          <input type="number" name="min_price" form="filter-form" placeholder="Min"
                 value="<?= $filters['min_price'] ?: '' ?>" min="0">
          <span>to</span>
          <input type="number" name="max_price" form="filter-form" placeholder="Max"
                 value="<?= $filters['max_price'] ?: '' ?>" min="0">
        </div>
      </div>

      <!-- Quick Filters -->
      <button id="clear-filters" class="btn btn-outline btn-full" style="margin-top:0.5rem;">
        <i class="fa-solid fa-rotate-left"></i> Clear Filters
      </button>

    </aside>

    <!-- Main Content -->
    <div class="marketplace-content">

      <!-- Toolbar -->
      <div class="marketplace-toolbar">
        <div class="toolbar-left">
          <!-- Type Tabs -->
          <div class="type-filter-tabs">
            <a class="type-tab <?= !$filters['listing_type'] ? 'active' : '' ?>"
               href="?<?= query_string(['listing_type' => ''], ['page']) ?>">
              <i class="fa-solid fa-th-large"></i> All
            </a>
            <a class="type-tab tab-sell <?= $filters['listing_type'] === 'sell' ? 'active' : '' ?>"
               href="?<?= query_string(['listing_type' => 'sell'], ['page']) ?>">
              <i class="fa-solid fa-tags"></i> Sell
            </a>
            <a class="type-tab tab-rent <?= $filters['listing_type'] === 'rent' ? 'active' : '' ?>"
               href="?<?= query_string(['listing_type' => 'rent'], ['page']) ?>">
              <i class="fa-solid fa-clock"></i> Rent
            </a>
            <a class="type-tab tab-borrow <?= $filters['listing_type'] === 'borrow' ? 'active' : '' ?>"
               href="?<?= query_string(['listing_type' => 'borrow'], ['page']) ?>">
              <i class="fa-solid fa-handshake"></i> Borrow
            </a>
          </div>

          <div class="results-count">
            <strong><?= number_format($total) ?></strong> listing<?= $total !== 1 ? 's' : '' ?> found
          </div>
        </div>

        <div class="toolbar-right">
          <select id="sort-select" class="sort-select">
            <option value="newest"     <?= $filters['sort'] === 'newest'     ? 'selected' : '' ?>>Newest First</option>
            <option value="oldest"     <?= $filters['sort'] === 'oldest'     ? 'selected' : '' ?>>Oldest First</option>
            <option value="price_asc"  <?= $filters['sort'] === 'price_asc'  ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="popular"    <?= $filters['sort'] === 'popular'    ? 'selected' : '' ?>>Most Popular</option>
          </select>
        </div>
      </div>

      <!-- Listings Grid -->
      <?php if (empty($listings)): ?>
        <div class="empty-state card" style="padding: 3rem;">
          <div class="empty-state-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
          <h3>No listings found</h3>
          <p>Try adjusting your filters or <a href="<?= APP_URL ?>/marketplace/create.php">create a listing</a>.</p>
          <a href="<?= APP_URL ?>/marketplace/index.php" class="btn btn-primary" style="margin-top:1rem;">
            <i class="fa-solid fa-rotate-left"></i> Clear All Filters
          </a>
        </div>
      <?php else: ?>
        <div class="listing-grid">
          <?php foreach ($listings as $listing):
            $isWishlisted = in_array($listing['id'], $wishlistedIds);
            $mainImg = $listing['primary_image'];
          ?>
          <div class="listing-card fade-in">
            <!-- Image -->
            <div class="listing-card-image">
              <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>">
                <?php if ($mainImg): ?>
                  <img src="<?= UPLOAD_URL ?>listings/<?= e($mainImg) ?>"
                       alt="<?= e($listing['title']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="listing-card-image-placeholder">
                    <i class="fa-solid <?= e($listing['category_icon'] ?? 'fa-box') ?>"></i>
                  </div>
                <?php endif; ?>
              </a>

              <!-- Badges -->
              <div class="listing-card-badges">
                <?= listing_type_badge($listing['listing_type']) ?>
                <?= condition_badge($listing['condition_type']) ?>
              </div>

              <!-- Wishlist Button -->
              <?php if ($listing['student_id'] != $studentId): ?>
              <button class="wishlist-btn <?= $isWishlisted ? 'wishlisted' : '' ?>"
                      data-listing-id="<?= $listing['id'] ?>"
                      title="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                <i class="fa-<?= $isWishlisted ? 'solid' : 'regular' ?> fa-heart"></i>
              </button>
              <?php endif; ?>
            </div>

            <!-- Body -->
            <div class="listing-card-body">
              <div class="listing-card-category">
                <i class="fa-solid <?= e($listing['category_icon']) ?>"></i>
                <?= e($listing['category_name']) ?>
              </div>

              <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>"
                 class="listing-card-title" style="text-decoration:none;color:inherit;">
                <?= e($listing['title']) ?>
              </a>

              <div class="listing-card-price">
                <?php if ($listing['listing_type'] === 'sell' && $listing['price']): ?>
                  <?= format_price($listing['price']) ?>
                <?php elseif ($listing['listing_type'] === 'rent' && $listing['rental_price_per_day']): ?>
                  <?= format_price($listing['rental_price_per_day']) ?>
                  <span class="per-day">/day</span>
                <?php else: ?>
                  <span style="color:var(--color-success);font-size:1rem;">Free</span>
                <?php endif; ?>
              </div>

              <div class="listing-card-seller">
                <div class="seller-avatar" style="display:flex;align-items:center;justify-content:center;background:var(--color-light-green);color:var(--color-secondary);font-size:12px;font-weight:700;">
                  <?= strtoupper(substr($listing['seller_name'], 0, 1)) ?>
                </div>
                <div class="seller-info">
                  <div class="seller-name"><?= e($listing['seller_name']) ?></div>
                  <div class="seller-dept"><?= e($listing['seller_dept'] ?? '') ?></div>
                </div>
                <?php if ($listing['seller_rating']): ?>
                  <div style="display:flex;align-items:center;gap:3px;font-size:0.75rem;color:var(--color-muted);">
                    <i class="fa-solid fa-star" style="color:#F59E0B;font-size:11px;"></i>
                    <?= number_format($listing['seller_rating'], 1) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Footer -->
            <div class="listing-card-footer">
              <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>"
                 class="btn btn-primary btn-sm" style="flex:1;">
                <i class="fa-solid fa-eye"></i> View
              </a>
              <?php if ($listing['listing_type'] === 'sell' && $listing['student_id'] != $studentId): ?>
                <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>#request"
                   class="btn btn-sell btn-sm">
                  <i class="fa-solid fa-bag-shopping"></i> Buy
                </a>
              <?php elseif ($listing['listing_type'] === 'rent' && $listing['student_id'] != $studentId): ?>
                <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>#request"
                   class="btn btn-rent btn-sm">
                  <i class="fa-solid fa-clock"></i> Rent
                </a>
              <?php elseif ($listing['listing_type'] === 'borrow' && $listing['student_id'] != $studentId): ?>
                <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $listing['id'] ?>#request"
                   class="btn btn-borrow btn-sm">
                  <i class="fa-solid fa-handshake"></i> Borrow
                </a>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
          <div class="pagination">
            <?php if ($pagination['has_prev']): ?>
              <a href="?<?= query_string(['page' => $page - 1]) ?>" class="pagination-btn">
                <i class="fa-solid fa-chevron-left"></i>
              </a>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end   = min($pagination['total_pages'], $page + 2);
            for ($p = $start; $p <= $end; $p++):
            ?>
              <a href="?<?= query_string(['page' => $p]) ?>"
                 class="pagination-btn <?= $p === $page ? 'active' : '' ?>">
                <?= $p ?>
              </a>
            <?php endfor; ?>

            <?php if ($pagination['has_next']): ?>
              <a href="?<?= query_string(['page' => $page + 1]) ?>" class="pagination-btn">
                <i class="fa-solid fa-chevron-right"></i>
              </a>
            <?php endif; ?>
          </div>
          <div style="text-align:center;color:var(--color-muted);font-size:0.8rem;margin-top:0.5rem;">
            Page <?= $page ?> of <?= $pagination['total_pages'] ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>

    </div><!-- /marketplace-content -->
  </div><!-- /marketplace-layout -->

</div><!-- /main-content -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
