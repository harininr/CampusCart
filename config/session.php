<?php
/**
 * CampusCart – Session Management
 */

if (session_status() === PHP_SESSION_NONE) {
    // Secure session settings
    ini_set('session.use_strict_mode',       1);
    ini_set('session.cookie_httponly',        1);
    ini_set('session.cookie_samesite',       'Strict');
    ini_set('session.gc_maxlifetime',        SESSION_LIFETIME);
    ini_set('session.use_only_cookies',      1);

    session_start();
}

// Regenerate session ID periodically
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

/**
 * Generate CSRF token
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * CSRF hidden input field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Check if user is logged in as student
 */
function is_student_logged_in(): bool {
    return isset($_SESSION['student_id'], $_SESSION['role']) && $_SESSION['role'] === 'student';
}

/**
 * Check if user is logged in as admin
 */
function is_admin_logged_in(): bool {
    return isset($_SESSION['admin_id'], $_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Get current student ID
 */
function current_student_id(): ?int {
    return $_SESSION['student_id'] ?? null;
}

/**
 * Get current admin ID
 */
function current_admin_id(): ?int {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Set flash message
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash messages
 */
function get_flash(): array {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}
