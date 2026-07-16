<?php
/**
 * CampusCart – api/notification.php
 * AJAX: Mark notification read / mark all read
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Notification.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!is_student_logged_in()) {
    echo json_encode(['success' => false]);
    exit;
}

if (!is_post() || !verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false]);
    exit;
}

$studentId = current_student_id();
$action    = $_POST['action'] ?? '';
$notifMdl  = new Notification();

if ($action === 'mark_read') {
    $id = (int)($_POST['id'] ?? 0);
    $notifMdl->markRead($id, $studentId);
    echo json_encode(['success' => true]);

} elseif ($action === 'mark_all') {
    $notifMdl->markAllRead($studentId, 'student');
    echo json_encode(['success' => true]);

} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
