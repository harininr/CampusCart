<?php
/**
 * CampusCart – auth/logout.php
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

// Log the action
if (is_admin_logged_in()) {
    require_once __DIR__ . '/../classes/Admin.php';
    $adminModel = new Admin();
    $adminModel->log(current_admin_id(), 'admin', 'LOGOUT', 'Admin logged out');
}

// Destroy session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

redirect(APP_URL . '/auth/login.php');
