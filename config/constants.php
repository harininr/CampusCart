<?php
/**
 * CampusCart – Application Constants
 */

// Application Info
define('APP_NAME',        'CampusCart');
define('APP_VERSION',     '1.0.0');
define('APP_URL',         'http://localhost/CampusCart');
define('APP_ROOT',        dirname(__DIR__));
define('APP_EMAIL',       'admin@campuscart.edu');

// Upload Settings
define('UPLOAD_DIR',      APP_ROOT . '/uploads/');
define('UPLOAD_URL',      APP_URL  . '/uploads/');
define('MAX_FILE_SIZE',   5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGES',  ['image/jpeg','image/png','image/webp','image/gif']);
define('MAX_LISTING_IMAGES', 5);

// Pagination
define('ITEMS_PER_PAGE',  12);
define('ADMIN_ITEMS_PER_PAGE', 20);

// Session
define('SESSION_LIFETIME', 3600 * 8); // 8 hours

// Listing statuses
define('STATUS_ACTIVE',   'active');
define('STATUS_SOLD',     'sold');
define('STATUS_RENTED',   'rented');
define('STATUS_BORROWED', 'borrowed');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_DELETED',  'deleted');

// Transaction statuses
define('TXN_PENDING',   'pending');
define('TXN_ACCEPTED',  'accepted');
define('TXN_REJECTED',  'rejected');
define('TXN_COMPLETED', 'completed');
define('TXN_CANCELLED', 'cancelled');

// User roles
define('ROLE_ADMIN',   'admin');
define('ROLE_STUDENT', 'student');

// Listing types
define('TYPE_SELL',   'sell');
define('TYPE_RENT',   'rent');
define('TYPE_BORROW', 'borrow');

// Condition types
define('COND_NEW',      'new');
define('COND_LIKE_NEW', 'like_new');
define('COND_GOOD',     'good');
define('COND_FAIR',     'fair');
define('COND_POOR',     'poor');
