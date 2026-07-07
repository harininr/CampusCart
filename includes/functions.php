<?php
/**
 * CampusCart – Global Helper Functions
 */

require_once __DIR__ . '/../config/constants.php';

/** Sanitize output for HTML */
function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Redirect to URL */
function redirect(string $url): never {
    header("Location: {$url}");
    exit;
}

/** Check if request is POST */
function is_post(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Format price in INR */
function format_price(mixed $amount): string {
    if ($amount === null || $amount === '') return 'N/A';
    return '₹' . number_format((float)$amount, 2);
}

/** Format date */
function format_date(string $date, string $format = 'd M Y'): string {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

/** Time ago */
function time_ago(string $datetime): string {
    $time   = time() - strtotime($datetime);
    $tokens = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
        1        => 'second',
    ];
    foreach ($tokens as $unit => $text) {
        if ($time < $unit) continue;
        $n = (int)floor($time / $unit);
        return $n . ' ' . $text . ($n > 1 ? 's' : '') . ' ago';
    }
    return 'just now';
}

/** Condition badge HTML */
function condition_badge(string $condition): string {
    $map = [
        'new'      => ['New',       'badge-success'],
        'like_new' => ['Like New',  'badge-primary'],
        'good'     => ['Good',      'badge-info'],
        'fair'     => ['Fair',      'badge-warning'],
        'poor'     => ['Poor',      'badge-danger'],
    ];
    [$label, $class] = $map[$condition] ?? ['Unknown', 'badge-secondary'];
    return "<span class=\"badge {$class}\">{$label}</span>";
}

/** Listing type badge HTML */
function listing_type_badge(string $type): string {
    $map = [
        'sell'   => ['For Sale',    'badge-sell'],
        'rent'   => ['For Rent',    'badge-rent'],
        'borrow' => ['Borrow',      'badge-borrow'],
    ];
    [$label, $class] = $map[$type] ?? ['Unknown', 'badge-secondary'];
    return "<span class=\"badge {$class}\">{$label}</span>";
}

/** Status badge HTML */
function status_badge(string $status): string {
    $map = [
        'active'    => ['Active',    'badge-success'],
        'sold'      => ['Sold',      'badge-secondary'],
        'rented'    => ['Rented',    'badge-warning'],
        'borrowed'  => ['Borrowed',  'badge-info'],
        'inactive'  => ['Inactive',  'badge-muted'],
        'deleted'   => ['Deleted',   'badge-danger'],
        'pending'   => ['Pending',   'badge-warning'],
        'accepted'  => ['Accepted',  'badge-success'],
        'rejected'  => ['Rejected',  'badge-danger'],
        'completed' => ['Completed', 'badge-primary'],
        'cancelled' => ['Cancelled', 'badge-secondary'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst($status), 'badge-secondary'];
    return "<span class=\"badge {$class}\">{$label}</span>";
}

/** Star rating HTML */
function star_rating(float $rating, bool $interactive = false): string {
    $html = '<div class="star-rating">';
    for ($i = 1; $i <= 5; $i++) {
        $filled = $i <= $rating ? 'filled' : ($i - 0.5 <= $rating ? 'half' : '');
        $icon   = $filled === 'half' ? 'fa-star-half-stroke' : 'fa-star';
        $html  .= "<i class=\"fa-solid {$icon} " . ($filled ? 'star-filled' : 'star-empty') . "\"></i>";
    }
    $html .= '</div>';
    return $html;
}

/** Get listing primary image URL */
function listing_image(array $listing, string $fallback = '/CampusCart/assets/images/no-image.png'): string {
    return !empty($listing['primary_image'])
        ? UPLOAD_URL . 'listings/' . e($listing['primary_image'])
        : $fallback;
}

/** Get student profile picture URL */
function student_avatar(array $student, string $fallback = '/CampusCart/assets/images/default-avatar.svg'): string {
    return !empty($student['profile_picture'])
        ? UPLOAD_URL . 'profiles/' . e($student['profile_picture'])
        : $fallback;
}

/** Handle file upload */
function upload_file(array $file, string $subDir = 'listings', string $prefix = 'img'): ?string {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_FILE_SIZE) return null;
    if (!in_array($file['type'], ALLOWED_IMAGES)) return null;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . uniqid() . '.' . strtolower($ext);
    $destDir  = UPLOAD_DIR . $subDir . '/';
    $destPath = $destDir . $filename;

    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $destPath)) return null;

    return $filename;
}

/** Paginate helper – returns array of page numbers */
function paginate(int $total, int $perPage, int $currentPage): array {
    $totalPages = (int)ceil($total / $perPage);
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'has_prev'    => $currentPage > 1,
        'has_next'    => $currentPage < $totalPages,
    ];
}

/** Build query string preserving existing params */
function query_string(array $merge = [], array $remove = []): string {
    $params = array_merge($_GET, $merge);
    foreach ($remove as $key) unset($params[$key]);
    return http_build_query($params);
}

/** Validate listing type */
function valid_listing_type(string $type): bool {
    return in_array($type, ['sell', 'rent', 'borrow']);
}

/** Validate condition */
function valid_condition(string $cond): bool {
    return in_array($cond, ['new', 'like_new', 'good', 'fair', 'poor']);
}

/** Truncate text */
function truncate(string $text, int $maxLen = 100): string {
    return mb_strlen($text) > $maxLen
        ? mb_substr($text, 0, $maxLen) . '...'
        : $text;
}

/** JSON response for API endpoints */
function json_response(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/** Generate category slug */
function slugify(string $text): string {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

/** Wishlist check */
function is_wishlisted(int $studentId, int $listingId): bool {
    $db    = Database::getInstance();
    $count = $db->fetchValue(
        "SELECT COUNT(*) FROM wishlist WHERE student_id=? AND listing_id=?",
        "ii", [$studentId, $listingId]
    );
    return (int)$count > 0;
}

/** Get departments list */
function get_departments(): array {
    return [
        'Computer Science',
        'Information Technology',
        'Electronics',
        'ECE',
        'Electrical',
        'Mechanical',
        'Civil Engineering',
        'Chemical Engineering',
        'Biotechnology',
        'Mathematics',
        'Physics',
        'Chemistry',
        'MBA',
        'MCA',
        'Others',
    ];
}
