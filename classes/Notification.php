<?php
/**
 * CampusCart – Notification Model
 */

require_once __DIR__ . '/Database.php';

class Notification {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Send a notification */
    public function send(int $userId, string $userType, string $type, string $title, string $message, string $link = ''): int {
        return $this->db->insert(
            "INSERT INTO notifications (user_id, user_type, type, title, message, link)
             VALUES (?,?,?,?,?,?)",
            "isssss",
            [$userId, $userType, $type, $title, $message, $link]
        );
    }

    /** Get notifications for a user */
    public function getForUser(int $userId, string $userType, int $limit = 50): array {
        return $this->db->fetchAll(
            "SELECT * FROM notifications
             WHERE user_id=? AND user_type=?
             ORDER BY created_at DESC
             LIMIT ?",
            "isi", [$userId, $userType, $limit]
        );
    }

    /** Count unread notifications */
    public function countUnread(int $userId, string $userType): int {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM notifications WHERE user_id=? AND user_type=? AND is_read=0",
            "is", [$userId, $userType]
        );
    }

    /** Mark a notification as read */
    public function markRead(int $id, int $userId): bool {
        return $this->db->execute(
            "UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?",
            "ii", [$id, $userId]
        ) > 0;
    }

    /** Mark all as read for a user */
    public function markAllRead(int $userId, string $userType): void {
        $this->db->execute(
            "UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type=? AND is_read=0",
            "is", [$userId, $userType]
        );
    }

    /** Delete a notification */
    public function delete(int $id, int $userId): bool {
        return $this->db->execute(
            "DELETE FROM notifications WHERE id=? AND user_id=?",
            "ii", [$id, $userId]
        ) > 0;
    }

    /** Notify seller about new request */
    public function notifyNewRequest(int $sellerId, string $buyerName, string $listingTitle, string $type, string $link): void {
        $typeLabel = ucfirst($type);
        $this->send(
            $sellerId, 'student', 'new_request',
            "New {$typeLabel} Request",
            "{$buyerName} wants to {$type} your listing: {$listingTitle}",
            $link
        );
    }

    /** Notify buyer about request status */
    public function notifyRequestStatus(int $buyerId, string $status, string $listingTitle, string $link): void {
        $title   = $status === 'accepted' ? 'Request Accepted!' : 'Request Rejected';
        $message = $status === 'accepted'
            ? "Your request for \"{$listingTitle}\" has been accepted. Please contact the seller."
            : "Your request for \"{$listingTitle}\" was declined.";

        $this->send($buyerId, 'student', "request_{$status}", $title, $message, $link);
    }

    /** Notify about review received */
    public function notifyReview(int $userId, string $reviewerName, int $rating, string $link): void {
        $this->send(
            $userId, 'student', 'review_received',
            'New Review Received',
            "{$reviewerName} left you a {$rating}-star review!",
            $link
        );
    }

    /** Get all notifications for admin */
    public function adminGetAll(int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        return $this->db->fetchAll(
            "SELECT n.*, 
                    CASE WHEN n.user_type='student' THEN s.name ELSE a.name END AS user_name
             FROM notifications n
             LEFT JOIN students s ON s.id=n.user_id AND n.user_type='student'
             LEFT JOIN admins   a ON a.id=n.user_id AND n.user_type='admin'
             ORDER BY n.created_at DESC
             LIMIT ? OFFSET ?",
            "ii", [$perPage, $offset]
        );
    }
}
