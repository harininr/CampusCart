<?php
/**
 * CampusCart – admin/index.php
 * Admin Dashboard
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/Transaction.php';
require_once __DIR__ . '/../classes/User.php';

require_admin();

$db        = Database::getInstance();
$adminMdl  = new Admin();
$listMdl   = new Listing();
$txnMdl    = new Transaction();
$userMdl   = new User();

// Summary stats
$totalStudents  = (int)$db->fetchValue("SELECT COUNT(*) FROM students WHERE is_active=1");
$totalListings  = (int)$db->fetchValue("SELECT COUNT(*) FROM listings WHERE status='active'");
$totalTxns      = (int)$db->fetchValue("SELECT COUNT(*) FROM transactions");
$pendingTxns    = (int)$db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='pending'");
$completedTxns  = (int)$db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='completed'");

// Revenue (completed sell transactions)
$totalRevenue = (float)($db->fetchValue(
    "SELECT COALESCE(SUM(amount),0) FROM transactions WHERE transaction_type='sell' AND status='completed'"
) ?? 0);

// Recent students
$recentStudents = $db->fetchAll(
    "SELECT id,name,email,department,year,created_at
     FROM students WHERE is_active=1 ORDER BY created_at DESC LIMIT 5"
);

// Recent listings
$recentListings = $db->fetchAll(
    "SELECT l.*, s.name AS seller_name, c.name AS category_name
     FROM listings l
     JOIN students s ON l.student_id=s.id
     JOIN categories c ON l.category_id=c.id
     ORDER BY l.created_at DESC LIMIT 5"
);

// Recent transactions
$recentTxns = $db->fetchAll(
    "SELECT t.*, l.title AS listing_title,
            b.name AS buyer_name, s.name AS seller_name
     FROM transactions t
     JOIN listings l ON t.listing_id=l.id
     JOIN students b ON t.buyer_id=b.id
     JOIN students s ON t.seller_id=s.id
     ORDER BY t.requested_at DESC LIMIT 8"
);

// Top sellers
$topSellers = $db->fetchAll(
    "SELECT s.id, s.name, s.department,
            COUNT(t.id) AS sales_count,
            COALESCE(SUM(t.amount),0) AS total_revenue
     FROM students s
     JOIN transactions t ON s.id=t.seller_id AND t.status='completed'
     GROUP BY s.id
     ORDER BY sales_count DESC LIMIT 5"
);

// Category distribution
$catStats = $db->fetchAll(
    "SELECT c.name, COUNT(l.id) AS listing_count
     FROM categories c LEFT JOIN listings l ON c.id=l.category_id AND l.status='active'
     GROUP BY c.id ORDER BY listing_count DESC LIMIT 8"
);
$maxCat = !empty($catStats) ? max(array_column($catStats, 'listing_count')) : 1;

// Monthly transactions (last 6 months)
$monthlyData = $db->fetchAll(
    "SELECT DATE_FORMAT(requested_at,'%b') AS month, COUNT(*) AS count
     FROM transactions
     WHERE requested_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY MONTH(requested_at), YEAR(requested_at)
     ORDER BY requested_at"
);

$pageTitle  = 'Admin Dashboard';
$extraCSS   = ['dashboard.css','admin.css'];
$extraJS    = ['admin.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">

  <!-- Overview Banner -->
  <div class="admin-overview-banner">
    <div class="banner-content">
      <div class="banner-title">Admin Control Panel</div>
      <div class="banner-subtitle">Welcome back, <?= e($_SESSION['name'] ?? 'Admin') ?>. Here's the campus overview for today.</div>
    </div>
    <div class="banner-icon"><i class="fa-solid fa-shield-halved"></i></div>
  </div>

  <!-- Admin Stats Grid -->
  <div class="admin-stats-grid">
    <div class="stat-card">
      <div class="stat-icon stat-icon-green"><i class="fa-solid fa-users"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= number_format($totalStudents) ?></div>
        <div class="stat-label">Active Students</div>
        <div class="stat-change up"><i class="fa-solid fa-arrow-trend-up"></i> Registered</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-blue"><i class="fa-solid fa-store"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= number_format($totalListings) ?></div>
        <div class="stat-label">Active Listings</div>
        <div class="stat-change"><i class="fa-solid fa-circle-dot"></i> Live</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-orange"><i class="fa-solid fa-receipt"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= number_format($totalTxns) ?></div>
        <div class="stat-label">Total Transactions</div>
        <div class="stat-change">
          <?= $completedTxns ?> completed
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-purple"><i class="fa-solid fa-clock"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= number_format($pendingTxns) ?></div>
        <div class="stat-label">Pending Requests</div>
        <div class="stat-change <?= $pendingTxns > 10 ? 'up' : '' ?>">
          <?= $pendingTxns > 0 ? 'Needs attention' : 'All clear' ?>
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#FEF9C3;color:#D97706;">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
      <div class="stat-info">
        <div class="stat-number"><?= format_price($totalRevenue) ?></div>
        <div class="stat-label">Campus Trade Volume</div>
        <div class="stat-change up"><i class="fa-solid fa-arrow-trend-up"></i> Completed sales</div>
      </div>
    </div>
  </div>

  <div class="dashboard-grid">
    <!-- Monthly Chart -->
    <div class="chart-card">
      <div class="chart-card-header">
        <div class="chart-card-title">
          <i class="fa-solid fa-chart-bar"></i>
          Transactions (Last 6 Months)
        </div>
      </div>
      <canvas id="monthly-chart" style="width:100%;height:250px;"></canvas>
    </div>

    <!-- Top Sellers -->
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-trophy"></i> Top Sellers</div>
        <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <div class="card-body" style="padding:0;">
        <?php if (empty($topSellers)): ?>
          <div class="empty-state" style="padding:2rem;">
            <div class="empty-state-icon"><i class="fa-solid fa-trophy"></i></div>
            <h3>No data yet</h3>
          </div>
        <?php else: ?>
          <?php foreach ($topSellers as $i => $seller): ?>
          <div class="seller-rank-item">
            <div class="rank-number <?= $i === 0 ? 'top1' : ($i === 1 ? 'top2' : ($i === 2 ? 'top3' : '')) ?>">
              <?= $i + 1 ?>
            </div>
            <div class="seller-rank-avatar" style="display:flex;align-items:center;justify-content:center;background:var(--color-light-green);color:var(--color-secondary);font-weight:700;">
              <?= strtoupper(substr($seller['name'], 0, 1)) ?>
            </div>
            <div class="seller-rank-info">
              <div class="seller-rank-name"><?= e($seller['name']) ?></div>
              <div class="seller-rank-dept"><?= e($seller['department'] ?? '') ?></div>
            </div>
            <div class="seller-rank-sales">
              <div class="seller-rank-count"><?= $seller['sales_count'] ?></div>
              <div class="seller-rank-label">sales</div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Category Distribution -->
  <div class="card" style="margin-bottom: var(--space-6);">
    <div class="card-header">
      <div class="card-title"><i class="fa-solid fa-chart-pie"></i> Category Distribution</div>
      <a href="<?= APP_URL ?>/admin/categories.php" class="btn btn-ghost btn-sm">Manage</a>
    </div>
    <div class="card-body">
      <?php foreach ($catStats as $cat): ?>
        <div class="category-bar-item">
          <div class="category-bar-name"><?= e($cat['name']) ?></div>
          <div class="category-bar-track">
            <div class="category-bar-fill"
                 style="width:<?= $maxCat > 0 ? round(($cat['listing_count'] / $maxCat) * 100) : 0 ?>%">
            </div>
          </div>
          <div class="category-bar-count"><?= $cat['listing_count'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Recent Transactions -->
  <div class="data-table-card">
    <div class="data-table-header">
      <div class="data-table-title">
        <i class="fa-solid fa-receipt"></i> Recent Transactions
      </div>
      <a href="<?= APP_URL ?>/admin/transactions.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="table-wrapper" style="border:none;box-shadow:none;">
      <table>
        <thead>
          <tr>
            <th>Item</th>
            <th>Type</th>
            <th>Buyer</th>
            <th>Seller</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentTxns)): ?>
            <tr>
              <td colspan="7" style="text-align:center;color:var(--color-muted);padding:2rem;">No transactions yet.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($recentTxns as $txn): ?>
            <tr data-searchable>
              <td><?= e(truncate($txn['listing_title'], 30)) ?></td>
              <td><?= listing_type_badge($txn['transaction_type']) ?></td>
              <td><?= e($txn['buyer_name']) ?></td>
              <td><?= e($txn['seller_name']) ?></td>
              <td style="font-weight:700;color:var(--color-primary);">
                <?= $txn['amount'] ? format_price($txn['amount']) : 'Free' ?>
              </td>
              <td><?= status_badge($txn['status']) ?></td>
              <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($txn['requested_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Listings + Recent Students (2 col) -->
  <div class="dashboard-grid" style="margin-top: var(--space-6);">
    <!-- Recent Listings -->
    <div class="data-table-card">
      <div class="data-table-header">
        <div class="data-table-title"><i class="fa-solid fa-store"></i> Recent Listings</div>
        <a href="<?= APP_URL ?>/admin/listings.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <div class="table-wrapper" style="border:none;box-shadow:none;">
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Seller</th>
              <th>Type</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentListings as $l): ?>
            <tr>
              <td><?= e(truncate($l['title'], 25)) ?></td>
              <td><?= e($l['category_name']) ?></td>
              <td><?= e($l['seller_name']) ?></td>
              <td><?= listing_type_badge($l['listing_type']) ?></td>
              <td>
                <div class="table-actions">
                  <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $l['id'] ?>"
                     class="action-btn action-btn-view" title="View">
                    <i class="fa-solid fa-eye"></i>
                  </a>
                  <a href="<?= APP_URL ?>/admin/listings.php?action=delete&id=<?= $l['id'] ?>"
                     class="action-btn action-btn-delete"
                     onclick="return confirm('Delete this listing?')" title="Delete">
                    <i class="fa-solid fa-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent Students -->
    <div class="data-table-card">
      <div class="data-table-header">
        <div class="data-table-title"><i class="fa-solid fa-users"></i> New Students</div>
        <a href="<?= APP_URL ?>/admin/students.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <div class="card-body" style="padding:0;">
        <?php foreach ($recentStudents as $stu): ?>
        <div class="seller-rank-item">
          <div class="student-table-img">
            <?= strtoupper(substr($stu['name'], 0, 1)) ?>
          </div>
          <div class="seller-rank-info">
            <div class="seller-rank-name"><?= e($stu['name']) ?></div>
            <div class="seller-rank-dept"><?= e($stu['department'] ?? '') ?> &bull; <?= e($stu['year'] ?? '') ?></div>
          </div>
          <div style="font-size:0.75rem;color:var(--color-muted);">
            <?= time_ago($stu['created_at']) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>

<?php
// Build chart data JSON
$monthLabels = array_column($monthlyData, 'month');
$monthCounts = array_column($monthlyData, 'count');

$inlineScript = "
document.addEventListener('DOMContentLoaded', () => {
  Charts.drawBar('monthly-chart',
    " . json_encode($monthLabels) . ",
    " . json_encode(array_map('intval', $monthCounts)) . "
  );
});
";
require_once __DIR__ . '/../includes/footer.php';
?>
