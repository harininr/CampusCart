<?php
/**
 * CampusCart – api/search.php
 * Live search suggestions (AJAX, JSON)
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!is_student_logged_in()) {
    echo json_encode(['results' => []]);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$db   = Database::getInstance();
$term = '%' . $q . '%';

$rows = $db->fetchAll(
    "SELECT l.id, l.title, c.name AS category, l.listing_type
     FROM listings l
     JOIN categories c ON l.category_id=c.id
     WHERE l.status='active' AND (l.title LIKE ? OR l.description LIKE ? OR c.name LIKE ? OR l.tags LIKE ?)
     ORDER BY l.view_count DESC, l.created_at DESC
     LIMIT 6",
    "ssss", [$term, $term, $term, $term]
);

$results = [];
foreach ($rows as $row) {
    $results[] = [
        'id'       => $row['id'],
        'title'    => $row['title'],
        'category' => $row['category'] . ' – ' . ucfirst($row['listing_type']),
    ];
}

echo json_encode(['results' => $results]);
