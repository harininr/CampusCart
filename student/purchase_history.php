<?php
/**
 * CampusCart – student/purchase_history.php
 * All transaction history for student (buy / sell / rent / borrow)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Transaction.php';

require_student();
$studentId = current_student_id();
$txnMdl    = new Transaction();
$db        = Database::getInstance();

$typeFilter = $_GET['type'] ?? 'all';
$roleFilter = $_GET['role'] ?? 'buyer'; // buyer or seller

$query = "SELECT t.*, l.title AS listing_title, l.listing_type,
                 (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS listing_image,
                 b.name AS buyer_name, s.name AS seller_name,
                 r.id AS review_id
          FROM transactions t
          JOIN listings l ON t.listing_id=l.id
          JOIN students b ON t.buyer_id=b.id
          JOIN students s ON t.seller_id=s.id
          LEFT JOIN reviews r ON r.transaction_id=t.id AND r.reviewer_id=?
          WHERE t.{$roleFilter}_id=?";
$params = [$studentId, $studentId];
$types  = "ii";

if ($typeFilter !== 'all') {
    $query  .= " AND t.transaction_type=?";
    $params[] = $typeFilter;
    $types  .= "s";
}

$query .= " ORDER BY t.requested_at DESC";
$transactions = $db->fetchAll($query, $types, $params);

$pageTitleMap = ['all' => 'All Transactions', 'buy' => 'Purchases', 'rent' => 'Rentals', 'borrow' => 'Borrows'];
$pageTitle    = $pageTitleMap[$typeFilter] ?? 'Transaction History';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-receipt" style="color:var(--color-accent);margin-right:8px;"></i>
        Transaction History
      </h1>
      <p class="page-subtitle"><?= count($transactions) ?> transaction<?= count($transactions) !== 1 ? 's' : '' ?></p>
    </div>
  </div>

  <!-- Filters -->
  <div style="display:flex;gap:1rem;margin-bottom:var(--space-5);flex-wrap:wrap;align-items:center;">
    <div class="type-filter-tabs">
      <?php foreach (['all'=>'All','buy'=>'Purchases','rent'=>'Rentals','borrow'=>'Borrows'] as $v => $l): ?>
        <a href="?type=<?= $v ?>&role=<?= $roleFilter ?>"
           class="type-tab <?= $typeFilter === $v ? 'active' : '' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>
    <div class="type-filter-tabs">
      <a href="?type=<?= $typeFilter ?>&role=buyer"   class="type-tab <?= $roleFilter === 'buyer' ? 'active' : '' ?>">
        <i class="fa-solid fa-bag-shopping"></i> As Buyer
      </a>
      <a href="?type=<?= $typeFilter ?>&role=seller"  class="type-tab <?= $roleFilter === 'seller' ? 'active' : '' ?>">
        <i class="fa-solid fa-tags"></i> As Seller
      </a>
    </div>
  </div>

  <?php if (empty($transactions)): ?>
    <div class="empty-state card" style="padding:3rem;">
      <div class="empty-state-icon"><i class="fa-solid fa-receipt"></i></div>
      <h3>No transactions found</h3>
      <p><a href="<?= APP_URL ?>/marketplace/index.php">Browse the marketplace</a> to start transacting.</p>
    </div>
  <?php else: ?>
    <div class="data-table-card">
      <div class="table-wrapper" style="border:none;box-shadow:none;">
        <table>
          <thead>
            <tr>
              <th>Item</th>
              <th>Type</th>
              <th><?= $roleFilter === 'buyer' ? 'Seller' : 'Buyer' ?></th>
              <th>Amount</th>
              <th>Status</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($transactions as $txn): ?>
            <tr>
              <td>
                <div class="student-table-avatar">
                  <?php if ($txn['listing_image']): ?>
                    <img src="<?= UPLOAD_URL ?>listings/<?= e($txn['listing_image']) ?>"
                         style="width:44px;height:44px;border-radius:8px;object-fit:cover;">
                  <?php else: ?>
                    <div class="student-table-img" style="border-radius:8px;width:44px;height:44px;font-size:16px;">
                      <i class="fa-solid fa-image"></i>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div style="font-weight:600;font-size:0.875rem;"><?= e(truncate($txn['listing_title'], 30)) ?></div>
                  </div>
                </div>
              </td>
              <td><?= listing_type_badge($txn['listing_type']) ?></td>
              <td><?= e($roleFilter === 'buyer' ? $txn['seller_name'] : $txn['buyer_name']) ?></td>
              <td style="font-weight:700;color:var(--color-primary);">
                <?= $txn['amount'] ? format_price($txn['amount']) : 'Free' ?>
              </td>
              <td><?= status_badge($txn['status']) ?></td>
              <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($txn['requested_at']) ?></td>
              <td>
                <div class="table-actions">
                  <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $txn['listing_id'] ?>"
                     class="action-btn action-btn-view" title="View"><i class="fa-solid fa-eye"></i></a>
                  <?php if ($txn['status'] === 'completed' && !$txn['review_id'] && $roleFilter === 'buyer'): ?>
                    <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $txn['listing_id'] ?>#review"
                       class="action-btn action-btn-edit" title="Review">
                      <i class="fa-solid fa-star"></i>
                    </a>
                  <?php endif; ?>
                  <?php if ($txn['status'] === 'accepted' && in_array($txn['listing_type'], ['rent','borrow'])): ?>
                    <form method="POST" action="<?= APP_URL ?>/api/request.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="complete">
                      <input type="hidden" name="txn_id" value="<?= $txn['id'] ?>">
                      <button type="submit" class="action-btn action-btn-edit" title="Mark Complete" style="cursor:pointer;">
                        <i class="fa-solid fa-check-double"></i>
                      </button>
                    </form>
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
