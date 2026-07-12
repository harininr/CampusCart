<?php
/**
 * CampusCart – Message Model (Private Chat System)
 */

require_once __DIR__ . '/Database.php';

class Message {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Create a new conversation */
    public function createConversation(int $txnId, int $sellerId, int $buyerId): int {
        // Check if conversation already exists for this transaction
        $existing = $this->db->fetchValue("SELECT id FROM conversations WHERE transaction_id=?", "i", [$txnId]);
        if ($existing) return (int)$existing;

        return $this->db->insert(
            "INSERT INTO conversations (transaction_id, seller_id, buyer_id) VALUES (?,?,?)",
            "iii", [$txnId, $sellerId, $buyerId]
        );
    }

    /** Get all conversations for a user */
    public function getConversationsForUser(int $userId): array {
        return $this->db->fetchAll(
            "SELECT c.*, 
                    t.transaction_type, t.status AS txn_status,
                    l.title AS listing_title, l.id AS listing_id,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS listing_image,
                    s1.name AS seller_name, s1.profile_picture AS seller_pic,
                    s2.name AS buyer_name, s2.profile_picture AS buyer_pic,
                    (SELECT message FROM messages WHERE conversation_id=c.id ORDER BY created_at DESC LIMIT 1) AS last_message,
                    (SELECT created_at FROM messages WHERE conversation_id=c.id ORDER BY created_at DESC LIMIT 1) AS last_message_time,
                    (SELECT COUNT(*) FROM messages WHERE conversation_id=c.id AND sender_id != ? AND is_read=0) AS unread_count
             FROM conversations c
             JOIN transactions t ON c.transaction_id = t.id
             JOIN listings l ON t.listing_id = l.id
             JOIN students s1 ON c.seller_id = s1.id
             JOIN students s2 ON c.buyer_id = s2.id
             WHERE c.seller_id=? OR c.buyer_id=?
             ORDER BY COALESCE(last_message_time, c.created_at) DESC",
            "iii", [$userId, $userId, $userId]
        );
    }

    /** Get a specific conversation */
    public function getConversation(int $convId, int $userId): ?array {
        $conv = $this->db->fetchOne(
            "SELECT c.*, 
                    t.transaction_type, t.status AS txn_status,
                    l.title AS listing_title, l.id AS listing_id,
                    s1.name AS seller_name, s1.profile_picture AS seller_pic,
                    s2.name AS buyer_name, s2.profile_picture AS buyer_pic
             FROM conversations c
             JOIN transactions t ON c.transaction_id = t.id
             JOIN listings l ON t.listing_id = l.id
             JOIN students s1 ON c.seller_id = s1.id
             JOIN students s2 ON c.buyer_id = s2.id
             WHERE c.id=? AND (c.seller_id=? OR c.buyer_id=?)",
            "iii", [$convId, $userId, $userId]
        );
        return $conv ?: null;
    }

    /** Send a message */
    public function sendMessage(int $convId, int $senderId, string $message): int {
        return $this->db->insert(
            "INSERT INTO messages (conversation_id, sender_id, message) VALUES (?,?,?)",
            "iis", [$convId, $senderId, $message]
        );
    }

    /** Get messages for a conversation */
    public function getMessages(int $convId, int $lastMessageId = 0): array {
        return $this->db->fetchAll(
            "SELECT m.*, s.name AS sender_name, s.profile_picture AS sender_pic
             FROM messages m
             JOIN students s ON m.sender_id = s.id
             WHERE m.conversation_id=? AND m.id > ?
             ORDER BY m.created_at ASC",
            "ii", [$convId, $lastMessageId]
        );
    }

    /** Mark messages as read */
    public function markMessagesAsRead(int $convId, int $userId): void {
        $this->db->execute(
            "UPDATE messages SET is_read=1 WHERE conversation_id=? AND sender_id != ? AND is_read=0",
            "ii", [$convId, $userId]
        );
    }

    /** Get total unread message count */
    public function getUnreadCount(int $userId): int {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM messages m
             JOIN conversations c ON m.conversation_id = c.id
             WHERE (c.seller_id=? OR c.buyer_id=?) AND m.sender_id != ? AND m.is_read=0",
            "iii", [$userId, $userId, $userId]
        );
    }
}
