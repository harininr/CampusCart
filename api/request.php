<?php
/**
 * CampusCart – api/request.php
 * Handle Buy/Rent/Borrow requests, Accept, Reject, Complete
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Transaction.php';
require_once __DIR__ . '/../classes/Listing.php';
require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../classes/Message.php';

require_student();

$studentId = current_student_id();

if (!is_post()) {
    set_flash('error', 'Invalid request method.');
    redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/student/dashboard.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid security token.');
    redirect($_SERVER['HTTP_REFERER'] ?? APP_URL . '/student/dashboard.php');
}

$action = trim($_POST['action'] ?? '');
$txnMdl = new Transaction();
$notif  = new Notification();
$db     = Database::getInstance();

switch ($action) {

    /* ================================================
       CREATE REQUEST (buy / rent / borrow)
       ================================================ */
    case 'create':
        $listingId   = (int)($_POST['listing_id']   ?? 0);
        $txnType     = $_POST['transaction_type']   ?? '';
        $rentStart   = $_POST['rent_start']         ?? null;
        $rentEnd     = $_POST['rent_end']            ?? null;
        $rentDays    = (int)($_POST['rent_days']     ?? 0);
        $amount      = (float)($_POST['amount']      ?? 0);
        $message     = trim($_POST['message']        ?? '');

        $listMdl = new Listing();
        $listing = $listMdl->findById($listingId);

        if (!$listing || $listing['status'] !== 'active') {
            set_flash('error', 'Listing is no longer available.');
            redirect(APP_URL . '/marketplace/index.php');
        }

        if ($listing['student_id'] == $studentId) {
            set_flash('error', 'You cannot request your own listing.');
            redirect(APP_URL . '/marketplace/listing.php?id=' . $listingId);
        }

        // Check no existing pending request
        $existing = $db->fetchOne(
            "SELECT id FROM transactions WHERE listing_id=? AND buyer_id=? AND status='pending'",
            "ii", [$listingId, $studentId]
        );
        if ($existing) {
            set_flash('warning', 'You already have a pending request for this item.');
            redirect(APP_URL . '/marketplace/listing.php?id=' . $listingId);
        }

        $txnData = [
            'listing_id'      => $listingId,
            'buyer_id'        => $studentId,
            'seller_id'       => $listing['student_id'],
            'type'            => $txnType,
            'amount'          => $amount ?: null,
            'deposit'         => $listing['security_deposit'] ?? null,
            'start_date'      => $rentStart ?: null,
            'end_date'        => $rentEnd   ?: null,
            'total_days'      => $rentDays  ?: null,
            'duration_days'   => $rentDays  ?: null,
            'message'         => $message   ?: null,
            'reason'          => $message   ?: null,
            'status'          => 'pending',
        ];

        $txnId = $txnMdl->createRequest($txnData);

        if ($txnId > 0) {
            $buyer = $db->fetchOne("SELECT name FROM students WHERE id=?", "i", [$studentId]);
            $notif->send(
                $listing['student_id'],
                'student',
                'new_request',
                'New ' . ucfirst($txnType) . ' Request',
                ($buyer['name'] ?? 'Someone') . ' wants to ' . $txnType . ' your "' . $listing['title'] . '".',
                APP_URL . '/student/my_listings.php'
            );
            set_flash('success', 'Request sent successfully! The seller will review your request.');
        } else {
            set_flash('error', 'Failed to create request. Please try again.');
        }

        redirect(APP_URL . '/marketplace/listing.php?id=' . $listingId);
        break;

    /* ================================================
       ACCEPT REQUEST (seller action)
       ================================================ */
    case 'accept':
        $txnId = (int)($_POST['txn_id'] ?? 0);
        $txn   = $txnMdl->findById($txnId);

        if (!$txn || $txn['seller_id'] != $studentId) {
            set_flash('error', 'Unauthorized action.');
            redirect(APP_URL . '/student/dashboard.php');
        }
        if ($txn['status'] !== 'pending') {
            set_flash('warning', 'This request is no longer pending.');
            redirect(APP_URL . '/student/dashboard.php');
        }

        if ($txnMdl->accept($txnId, $studentId)) {
            $msgMdl = new Message();
            $convId = $msgMdl->createConversation($txnId, $studentId, $txn['buyer_id']);
            
            $markReserved = !empty($_POST['mark_reserved']);
            if ($markReserved) {
                $db->query("UPDATE listings SET status='reserved' WHERE id=?", "i", [$txn['listing_id']]);
            } else if ($txn['transaction_type'] === 'sell') {
                // Historically, sell requests marked the item as sold immediately.
                $db->query("UPDATE listings SET status='sold' WHERE id=?", "i", [$txn['listing_id']]);
            }
            // Notify buyer
            $buyer = $db->fetchOne("SELECT name FROM students WHERE id=?", "i", [$txn['buyer_id']]);
            $listing = $db->fetchOne("SELECT title FROM listings WHERE id=?", "i", [$txn['listing_id']]);
            $notif->send(
                $txn['buyer_id'],
                'student',
                'request_accepted',
                'Request Accepted',
                'Your request for "' . ($listing['title'] ?? 'item') . '" has been accepted. You can now chat with the seller to coordinate.',
                APP_URL . '/student/messages.php?conv_id=' . $convId
            );
            set_flash('success', 'Request accepted. The buyer has been notified.');
            redirect(APP_URL . '/student/messages.php?conv_id=' . $convId);
        } else {
            set_flash('error', 'Failed to accept request.');
            redirect(APP_URL . '/student/dashboard.php');
        }
        break;

    /* ================================================
       REJECT REQUEST (seller action)
       ================================================ */
    case 'reject':
        $txnId  = (int)($_POST['txn_id'] ?? 0);
        $reason = trim($_POST['rejection_reason'] ?? '');
        $txn    = $txnMdl->findById($txnId);

        if (!$txn || $txn['seller_id'] != $studentId) {
            set_flash('error', 'Unauthorized action.');
            redirect(APP_URL . '/student/dashboard.php');
        }

        if ($txnMdl->reject($txnId, $studentId, $reason ?: '')) {
            $listing = $db->fetchOne("SELECT title FROM listings WHERE id=?", "i", [$txn['listing_id']]);
            $notif->send(
                $txn['buyer_id'],
                'student',
                'request_rejected',
                'Request Rejected',
                'Your request for "' . ($listing['title'] ?? 'item') . '" was not accepted.' . ($reason ? ' Reason: ' . $reason : ''),
                APP_URL . '/marketplace/index.php'
            );
            set_flash('info', 'Request rejected. The buyer has been notified.');
        } else {
            set_flash('error', 'Failed to reject request.');
        }
        redirect(APP_URL . '/student/dashboard.php');
        break;

    /* ================================================
       COMPLETE TRANSACTION (return for rent/borrow)
       ================================================ */
    case 'complete':
        $txnId = (int)($_POST['txn_id'] ?? 0);
        $txn   = $txnMdl->findById($txnId);

        if (!$txn || !in_array($studentId, [$txn['buyer_id'], $txn['seller_id']])) {
            set_flash('error', 'Unauthorized action.');
            redirect(APP_URL . '/student/dashboard.php');
        }

        if ($txnMdl->complete($txnId, $studentId)) {
            // Restore listing to active if rent/borrow
            if (in_array($txn['transaction_type'], ['rent', 'borrow'])) {
                $db->query(
                    "UPDATE listings SET status='active' WHERE id=?",
                    "i", [$txn['listing_id']]
                );
            }
            // Notify other party
            $otherId = $studentId == $txn['buyer_id'] ? $txn['seller_id'] : $txn['buyer_id'];
            $listing = $db->fetchOne("SELECT title FROM listings WHERE id=?", "i", [$txn['listing_id']]);
            $notif->send(
                $otherId,
                'student',
                'request_accepted',
                'Transaction Completed',
                'The transaction for "' . ($listing['title'] ?? 'item') . '" has been marked complete.',
                APP_URL . '/student/purchase_history.php'
            );
            set_flash('success', 'Transaction marked as completed.');
        } else {
            set_flash('error', 'Failed to complete transaction.');
        }
        redirect(APP_URL . '/student/dashboard.php');
        break;

    default:
        set_flash('error', 'Unknown action.');
        redirect(APP_URL . '/student/dashboard.php');
}
