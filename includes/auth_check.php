<?php
/**
 * CampusCart – Auth Guard
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/functions.php';

/**
 * Require student login – redirect to login if not authenticated
 */
function require_student(): void {
    if (!is_student_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect(APP_URL . '/auth/login.php');
    }
}

/**
 * Require admin login – redirect to admin login if not authenticated
 */
function require_admin(): void {
    if (!is_admin_logged_in()) {
        set_flash('warning', 'Admin access required.');
        redirect(APP_URL . '/auth/login.php?role=admin');
    }
}

/**
 * Redirect already-logged-in users away from auth pages
 */
function redirect_if_logged_in(): void {
    if (is_student_logged_in()) {
        redirect(APP_URL . '/student/dashboard.php');
    }
    if (is_admin_logged_in()) {
        redirect(APP_URL . '/admin/index.php');
    }
}
