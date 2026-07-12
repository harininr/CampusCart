<?php
/**
 * CampusCart – student/messages.php
 * Private Chat System
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Message.php';

require_student();
$studentId = current_student_id();

$msgMdl = new Message();
$conversations = $msgMdl->getConversationsForUser($studentId);

$activeConvId = (int)($_GET['conv_id'] ?? 0);
if ($activeConvId === 0 && !empty($conversations)) {
    $activeConvId = $conversations[0]['id'];
}

$activeConv = null;
if ($activeConvId > 0) {
    $activeConv = $msgMdl->getConversation($activeConvId, $studentId);
    if ($activeConv) {
        $msgMdl->markMessagesAsRead($activeConvId, $studentId);
    }
}

$pageTitle = 'Messages';
$extraCSS  = ['messages.css'];
$extraJS   = ['messages.js'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content">
  <div class="chat-container">
    
    <!-- Left Sidebar: Conversations List -->
    <div class="chat-sidebar">
      <div class="chat-sidebar-header">
        <h2><i class="fa-solid fa-comments"></i> Messages</h2>
      </div>
      <div class="chat-conversations">
        <?php if (empty($conversations)): ?>
            <div class="empty-state">
                <p>No active conversations.</p>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $c): 
                $otherName = ($c['seller_id'] == $studentId) ? $c['buyer_name'] : $c['seller_name'];
                $otherPic  = ($c['seller_id'] == $studentId) ? $c['buyer_pic'] : $c['seller_pic'];
                $picUrl    = $otherPic ? APP_URL . '/uploads/profiles/' . $otherPic : APP_URL . '/assets/images/default-avatar.svg';
                $isActive  = ($c['id'] == $activeConvId) ? 'active' : '';
            ?>
            <a href="?conv_id=<?= $c['id'] ?>" class="chat-conv-item <?= $isActive ?>">
                <img src="<?= e($picUrl) ?>" alt="Avatar" class="chat-avatar">
                <div class="chat-conv-info">
                    <div class="chat-conv-header">
                        <span class="chat-conv-name"><?= e($otherName) ?></span>
                        <?php if ($c['unread_count'] > 0): ?>
                            <span class="chat-unread-badge"><?= $c['unread_count'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="chat-conv-item-title"><?= e($c['listing_title']) ?></div>
                    <div class="chat-conv-lastmsg"><?= e($c['last_message'] ?? 'No messages yet') ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Area: Chat Window -->
    <div class="chat-window">
        <?php if ($activeConv): 
            $otherName = ($activeConv['seller_id'] == $studentId) ? $activeConv['buyer_name'] : $activeConv['seller_name'];
            $otherPic  = ($activeConv['seller_id'] == $studentId) ? $activeConv['buyer_pic'] : $activeConv['seller_pic'];
            $picUrl    = $otherPic ? APP_URL . '/uploads/profiles/' . $otherPic : APP_URL . '/assets/images/default-avatar.svg';
        ?>
            <!-- Chat Header -->
            <div class="chat-header">
                <img src="<?= e($picUrl) ?>" alt="Avatar" class="chat-avatar">
                <div class="chat-header-info">
                    <h3 style="margin:0;font-size:1.1rem;"><?= e($otherName) ?></h3>
                    <div class="chat-header-listing">
                        Regarding: <a href="<?= APP_URL ?>/marketplace/listing.php?id=<?= $activeConv['listing_id'] ?>"><?= e($activeConv['listing_title']) ?></a>
                        <span class="badge badge-outline"><?= ucfirst(e($activeConv['txn_status'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Chat Messages Area -->
            <div class="chat-messages" id="chatMessages" data-conv-id="<?= $activeConv['id'] ?>">
                <!-- Messages will be loaded here via AJAX -->
                <div class="loading-messages">
                    <i class="fa-solid fa-spinner fa-spin"></i> Loading...
                </div>
            </div>

            <!-- Chat Input Area -->
            <div class="chat-input-area">
                <form id="chatForm" onsubmit="return false;">
                    <input type="hidden" id="convId" value="<?= $activeConv['id'] ?>">
                    <?php if ($activeConv['txn_status'] === 'accepted'): ?>
                        <input type="text" id="chatInput" placeholder="Type a message..." autocomplete="off">
                        <button type="submit" id="sendBtn" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i></button>
                    <?php else: ?>
                        <input type="text" id="chatInput" placeholder="Chat is disabled for <?= e($activeConv['txn_status']) ?> requests." disabled>
                        <button type="button" id="sendBtn" class="btn btn-secondary" disabled><i class="fa-solid fa-paper-plane"></i></button>
                    <?php endif; ?>
                </form>
            </div>
            
        <?php else: ?>
            <div class="chat-empty-window">
                <i class="fa-solid fa-comments" style="font-size: 4rem; color: var(--color-gray-light); margin-bottom: 1rem;"></i>
                <h2>Select a conversation to start chatting</h2>
            </div>
        <?php endif; ?>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
