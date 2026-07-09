<?php
/**
 * CampusCart – student/dashboard.php
 * Student Dashboard with stats, quick actions, listings, requests
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/Transaction.php';
require_once __DIR__ . '/../classes/Notification.php';

require_student();

$studentId = current_student_id();
$userModel = new User();
$student   = $userModel->findById($studentId);
if (!$student) { set_flash('error', 'Account not found.'); redirect(APP_URL . '/auth/logout.php'); }

$listingModel = new Listing();
$txnModel     = new Transaction();
$notifModel   = new Notification();

// Stats
$myListings  = $listingModel->getByStudent($studentId);
$purchases   = $txnModel->getByBuyer($studentId, 'buy', 'completed');
$rentals     = $txnModel->getByBuyer($studentId, 'rent');
$borrows     = $txnModel->getByBuyer($studentId, 'borrow');
$pendingReqs = $txnModel->getBySeller($studentId, 'pending');
$notifications = $notifModel->getForUser($studentId, 'student', 5);
$recentTxns  = $txnModel->getByBuyer($studentId);

// Wishlist count
$db = Database::getInstance();
$wishlistCount = (int)$db->fetchValue("SELECT COUNT(*) FROM wishlist WHERE student_id=?", "i", [$studentId]);

$pageTitle = 'Dashboard';
$extraCSS  = ['dashboard.css'];
$extraJS   = ['marketplace.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <!-- Page Header -->
  <div class="page-header">
    <div>
      <h1 class="page-title">
        <i class="fa-solid fa-gauge" style="color:var(--color-accent);margin-right:8px;"></i>
        Dashboard
      </h1>
      <p class="page-subtitle">
        Good <?= date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening') ?>,
        <strong><?= e($student['name']) ?></strong>!
        Here's what's happening on your marketplace.
      </p>
    </div>
    <a href="<?= APP_URL ?>/marketplace/create.php" class="btn btn-primary">
      <i class="fa-solid fa-plus"></i> New Listing
    </a>
  </div>

  <!-- Profile Banner -->
  <div class="profile-card">
    <div class="profile-card-inner">
      <img src="<?= student_avatar($student) ?>" alt="Profile" class="profile-card-avatar">
      <div class="profile-card-info">
        <div class="profile-card-name"><?= e($student['name']) ?></div>
        <div class="profile-card-dept">
          <i class="fa-solid fa-building-columns"></i>
          <?= e($student['department'] ?? 'Department not set') ?>
        </div>
        <div class="profile-card-year">
          <i class="fa-solid fa-graduation-cap"></i>
          <?= e($student['year'] ?? 'Year not set') ?>
          <?php if ($student['roll_number']): ?>
            &nbsp;|&nbsp; <?= e($student['roll_number']) ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($student['average_rating']): ?>
      <div style="text-align:right;">
        <div style="font-size:1.5rem;font-weight:800;color:white;"><?= number_format($student['average_rating'], 1) ?></div>
        <?= star_rating((float)$student['average_rating']) ?>
        <div style="font-size:0.75rem;opacity:0.7;margin-top:2px;"><?= $student['total_reviews'] ?> reviews</div>
      </div>
      <?php endif; ?>
    </div>
    <div class="profile-card-stats">
      <div class="profile-stat">
        <span class="profile-stat-number"><?= count($myListings) ?></span>
        <span class="profile-stat-label">My Listings</span>
      </div>
      <div class="profile-stat">
        <span class="profile-stat-number"><?= count($purchases) ?></span>
        <span class="profile-stat-label">Purchases</span>
      </div>
      <div class="profile-stat">
        <span class="profile-stat-number"><?= count($rentals) ?></span>
        <span class="profile-stat-label">Rentals</span>
      </div>
      <div class="profile-stat">
        <span class="profile-stat-number"><?= $wishlistCount ?></span>
        <span class="profile-stat-label">Wishlist</span>
      </div>
    </div>
  </div>

  <!-- Stats Cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon stat-icon-green"><i class="fa-solid fa-list-check"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= count($myListings) ?></div>
        <div class="stat-label">My Listings</div>
        <div class="stat-change up">
          <i class="fa-solid fa-arrow-trend-up"></i>
          <?= count(array_filter($myListings, fn($l) => $l['status'] === 'active')) ?> active
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-blue"><i class="fa-solid fa-bag-shopping"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= count($purchases) ?></div>
        <div class="stat-label">Purchases Made</div>
        <div class="stat-change"><i class="fa-solid fa-circle-check"></i> Completed</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-orange"><i class="fa-solid fa-clock-rotate-left"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= count($rentals) ?></div>
        <div class="stat-label">Rental History</div>
        <div class="stat-change">
          <?= count(array_filter($rentals, fn($r) => in_array($r['status'], ['pending','accepted']))) ?> active
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-purple"><i class="fa-solid fa-handshake"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= count($borrows) ?></div>
        <div class="stat-label">Borrow History</div>
        <div class="stat-change">
          <?= count(array_filter($borrows, fn($b) => in_array($b['status'], ['pending','accepted']))) ?> active
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="section-header">
    <div class="section-title"><i class="fa-solid fa-bolt"></i> Quick Actions</div>
  </div>
  <div class="quick-actions">
    <a href="<?= APP_URL ?>/marketplace/create.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-plus"></i></div>
      <div class="quick-action-label">Create Listing</div>
      <div class="quick-action-sub">Sell, rent, or lend an item</div>
    </a>
    <a href="<?= APP_URL ?>/marketplace/index.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-store"></i></div>
      <div class="quick-action-label">Browse Marketplace</div>
      <div class="quick-action-sub">Find what you need</div>
    </a>
    <a href="<?= APP_URL ?>/student/wishlist.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-heart"></i></div>
      <div class="quick-action-label">My Wishlist</div>
      <div class="quick-action-sub"><?= $wishlistCount ?> saved items</div>
    </a>
    <a href="<?= APP_URL ?>/student/my_listings.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-list"></i></div>
      <div class="quick-action-label">My Listings</div>
      <div class="quick-action-sub">Manage your posts</div>
    </a>
    <a href="<?= APP_URL ?>/student/profile.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-user-pen"></i></div>
      <div class="quick-action-label">Edit Profile</div>
      <div class="quick-action-sub">Update your information</div>
    </a>
    <a href="<?= APP_URL ?>/student/notifications.php" class="quick-action-card">
      <div class="quick-action-icon"><i class="fa-solid fa-bell"></i></div>
      <div class="quick-action-label">Notifications</div>
      <div class="quick-action-sub">Stay up to date</div>
    </a>
  </div>

  <div class="dashboard-grid">
    <!-- Pending Requests (as Seller) -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="fa-solid fa-inbox"></i>
          Incoming Requests
          <?php if ($pendingReqs): ?>
            <span class="badge badge-warning"><?= count($pendingReqs) ?></span>
          <?php endif; ?>
        </div>
        <a href="<?= APP_URL ?>/student/my_listings.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <div class="card-body" style="padding: 0;">
        <?php if (empty($pendingReqs)): ?>
          <div class="empty-state" style="padding: 2rem;">
            <div class="empty-state-icon"><i class="fa-solid fa-inbox"></i></div>
            <h3>No pending requests</h3>
            <p>When buyers request your items, they'll appear here.</p>
          </div>
        <?php else: ?>
          <?php foreach (array_slice($pendingReqs, 0, 5) as $req): ?>
            <div class="request-item">
              <?php if ($req['listing_image']): ?>
                <img src="<?= UPLOAD_URL ?>listings/<?= e($req['listing_image']) ?>"
                     alt="Item" class="request-item-img">
              <?php else: ?>
                <div class="request-item-img" style="display:flex;align-items:center;justify-content:center;background:var(--color-light-green);color:var(--color-secondary);">
                  <i class="fa-solid fa-image"></i>
                </div>
              <?php endif; ?>
              <div class="request-item-info">
                <div class="request-item-title"><?= e(truncate($req['listing_title'], 40)) ?></div>
                <div class="request-item-from">
                  <i class="fa-solid fa-user" style="font-size:10px;"></i>
                  <?= e($req['buyer_name']) ?>
                  &nbsp;|&nbsp; <?= listing_type_badge($req['transaction_type']) ?>
                </div>
                <div class="request-item-time"><?= time_ago($req['requested_at']) ?></div>
              </div>
              <div class="request-actions">
                <form method="POST" action="<?= APP_URL ?>/api/request.php" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                  <input type="hidden" name="action" value="accept">
                  <input type="hidden" name="txn_id" value="<?= $req['id'] ?>">
                  <label style="font-size: 0.7rem; margin-right: 5px; display:inline-flex; align-items:center;">
                      <input type="checkbox" name="mark_reserved" value="1" checked style="margin-right:2px;"> Reserve
                  </label>
                  <button type="submit" class="btn btn-secondary btn-sm" title="Accept">
                    <i class="fa-solid fa-check"></i>
                  </button>
                </form>
                <button class="btn btn-danger btn-sm"
                        onclick="showRejectModal(<?= $req['id'] ?>)"
                        title="Reject">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Recent Notifications -->
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-bell"></i> Notifications</div>
        <a href="<?= APP_URL ?>/student/notifications.php" class="btn btn-ghost btn-sm">View All</a>
      </div>
      <div style="padding:0;">
        <?php if (empty($notifications)): ?>
          <div class="empty-state" style="padding: 2rem;">
            <div class="empty-state-icon"><i class="fa-solid fa-bell-slash"></i></div>
            <h3>No notifications</h3>
            <p>You're all caught up!</p>
          </div>
        <?php else: ?>
          <?php foreach ($notifications as $notif):
            $iconClass = [
              'new_request'       => 'notif-new-request    fa-inbox',
              'request_accepted'  => 'notif-request-accepted fa-circle-check',
              'request_rejected'  => 'notif-request-rejected fa-circle-xmark',
              'review_received'   => 'notif-review-received  fa-star',
            ][$notif['type']] ?? 'notif-new-listing fa-bell';
            [$iconBg, $iconFa] = explode(' ', $iconClass . ' ');
          ?>
          <div class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>"
               onclick="markNotificationRead(<?= $notif['id'] ?>, '<?= e($notif['link'] ?? '') ?>')">
            <div class="notification-icon <?= $iconBg ?>">
              <i class="fa-solid <?= trim($iconFa) ?>"></i>
            </div>
            <div class="notification-content">
              <div class="notification-title"><?= e($notif['title']) ?></div>
              <div class="notification-message"><?= e(truncate($notif['message'], 60)) ?></div>
              <div class="notification-time"><?= time_ago($notif['created_at']) ?></div>
            </div>
            <?php if (!$notif['is_read']): ?>
              <div class="unread-dot"></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Transactions -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fa-solid fa-receipt"></i> Recent Transactions</div>
      <a href="<?= APP_URL ?>/student/purchase_history.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($recentTxns)): ?>
        <div class="empty-state" style="padding: 2rem;">
          <div class="empty-state-icon"><i class="fa-solid fa-receipt"></i></div>
          <h3>No transactions yet</h3>
          <p><a href="<?= APP_URL ?>/marketplace/index.php">Browse the marketplace</a> to get started.</p>
        </div>
      <?php else: ?>
        <div class="table-wrapper" style="border:none;box-shadow:none;">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Seller</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (array_slice($recentTxns, 0, 8) as $txn): ?>
              <tr>
                <td>
                  <div class="td-avatar">
                    <?php if ($txn['listing_image']): ?>
                      <img src="<?= UPLOAD_URL ?>listings/<?= e($txn['listing_image']) ?>" class="td-img">
                    <?php else: ?>
                      <div class="td-img" style="display:flex;align-items:center;justify-content:center;background:var(--color-light-green);color:var(--color-secondary);">
                        <i class="fa-solid fa-image"></i>
                      </div>
                    <?php endif; ?>
                    <div>
                      <div style="font-weight:600;font-size:0.875rem;"><?= e(truncate($txn['listing_title'], 30)) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= listing_type_badge($txn['transaction_type']) ?></td>
                <td><?= e($txn['seller_name']) ?></td>
                <td style="font-weight:700;color:var(--color-primary);">
                  <?= $txn['amount'] ? format_price($txn['amount']) : 'Free' ?>
                </td>
                <td><?= status_badge($txn['status']) ?></td>
                <td style="color:var(--color-muted);font-size:0.8rem;"><?= format_date($txn['requested_at']) ?></td>
                <td>
                  <?php if ($txn['status'] === 'completed' && !$txn['reviewed']): ?>
                    <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $txn['listing_id'] ?>#review"
                       class="btn btn-secondary btn-sm">
                      <i class="fa-solid fa-star"></i> Review
                    </a>
                  <?php elseif ($txn['status'] === 'accepted' &&
                                in_array($txn['transaction_type'], ['rent','borrow'])): ?>
                    <form method="POST" action="<?= APP_URL ?>/api/request.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="complete">
                      <input type="hidden" name="txn_id" value="<?= $txn['id'] ?>">
                      <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-check-double"></i> Return
                      </button>
                    </form>
                  <?php else: ?>
                    <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $txn['listing_id'] ?>"
                       class="btn btn-ghost btn-sm">View</a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div id="reject-modal" class="modal-overlay">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-title"><i class="fa-solid fa-xmark"></i> Reject Request</div>
      <button class="modal-close" onclick="Modal.close('reject-modal')"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <form method="POST" action="<?= APP_URL ?>/api/request.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="txn_id" id="reject-txn-id">
        <div class="form-group">
          <label class="form-label">Reason for Rejection (optional)</label>
          <textarea name="rejection_reason" class="form-control" rows="3"
                    placeholder="Let the buyer know why..."></textarea>
        </div>
        <div class="modal-footer" style="padding:0;border:none;margin-top:1rem;">
          <button type="button" class="btn btn-ghost" onclick="Modal.close('reject-modal')">Cancel</button>
          <button type="submit" class="btn btn-danger">
            <i class="fa-solid fa-xmark"></i> Reject Request
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$inlineScript = "
function showRejectModal(txnId) {
  document.getElementById('reject-txn-id').value = txnId;
  Modal.open('reject-modal');
}
";
require_once __DIR__ . '/../includes/footer.php';
?>
