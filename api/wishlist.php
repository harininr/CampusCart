<?php
/**
 * CampusCart – api/wishlist.php
 * AJAX endpoint for wishlist add/remove
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!is_student_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

if (!is_post()) {
    echo json_encode(['success' => false, 'message' => 'Invalid method.']);
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid token.']);
    exit;
}

$action    = $_POST['action']     ?? '';
$listingId = (int)($_POST['listing_id'] ?? 0);
$studentId = current_student_id();
$db        = Database::getInstance();

if ($listingId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid listing.']);
    exit;
}

// Check listing exists
$listingExists = $db->fetchValue("SELECT COUNT(*) FROM listings WHERE id=? AND status='active'", "i", [$listingId]);
if (!$listingExists) {
    echo json_encode(['success' => false, 'message' => 'Listing not found.']);
    exit;
}

if ($action === 'add') {
    $exists = $db->fetchValue(
        "SELECT COUNT(*) FROM wishlist WHERE student_id=? AND listing_id=?",
        "ii", [$studentId, $listingId]
    );
    if ($exists) {
        echo json_encode(['success' => true, 'message' => 'Already in wishlist.']);
        exit;
    }
    $db->query(
        "INSERT INTO wishlist (student_id, listing_id) VALUES (?,?)",
        "ii", [$studentId, $listingId]
    );
    echo json_encode(['success' => true, 'message' => 'Added to wishlist.']);

} elseif ($action === 'remove') {
    $db->query(
        "DELETE FROM wishlist WHERE student_id=? AND listing_id=?",
        "ii", [$studentId, $listingId]
    );
    echo json_encode(['success' => true, 'message' => 'Removed from wishlist.']);

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
