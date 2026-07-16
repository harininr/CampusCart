<?php
/**
 * CampusCart – api/chat.php
 * AJAX endpoint for sending and fetching messages
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Message.php';

// Force JSON response
header('Content-Type: application/json');

if (!is_student_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$studentId = current_student_id();
$msgMdl = new Message();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$convId = (int)($_POST['conv_id'] ?? $_GET['conv_id'] ?? 0);

if (!$convId) {
    echo json_encode(['status' => 'error', 'message' => 'Conversation ID missing']);
    exit;
}

// Ensure user is part of the conversation
$conv = $msgMdl->getConversation($convId, $studentId);
if (!$conv) {
    echo json_encode(['status' => 'error', 'message' => 'Conversation not found or unauthorized']);
    exit;
}

switch ($action) {
    case 'send':
        if (!is_post()) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
            exit;
        }
        $message = trim($_POST['message'] ?? '');
        if (empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Message cannot be empty']);
            exit;
        }

        $msgId = $msgMdl->sendMessage($convId, $studentId, $message);
        if ($msgId > 0) {
            echo json_encode(['status' => 'success', 'msg_id' => $msgId]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to send message']);
        }
        break;

    case 'fetch':
        $lastId = (int)($_GET['last_id'] ?? 0);
        $messages = $msgMdl->getMessages($convId, $lastId);
        
        // Mark as read if we fetched any messages from the other user
        $hasNew = false;
        foreach ($messages as $m) {
            if ($m['sender_id'] != $studentId) {
                $hasNew = true;
                break;
            }
        }
        if ($hasNew) {
            $msgMdl->markMessagesAsRead($convId, $studentId);
        }

        echo json_encode([
            'status' => 'success',
            'messages' => $messages,
            'current_user_id' => $studentId
        ]);
        break;

    case 'read':
        $msgMdl->markMessagesAsRead($convId, $studentId);
        echo json_encode(['status' => 'success']);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
}
