<?php
/**
 * CampusCart – Review & Rating Model
 */

require_once __DIR__ . '/Database.php';

class Review {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Submit a review */
    public function submit(array $data): int {
        $this->db->beginTransaction();
        try {
            $reviewId = $this->db->insert(
                "INSERT INTO reviews (transaction_id, reviewer_id, reviewee_id, listing_id, rating, review_text, review_type)
                 VALUES (?,?,?,?,?,?,?)",
                "iiiisss",
                [
                    (int)$data['transaction_id'],
                    (int)$data['reviewer_id'],
                    (int)$data['reviewee_id'],
                    (int)$data['listing_id'],
                    (int)$data['rating'],
                    $data['review_text'] ?? null,
                    $data['review_type'],
                ]
            );

            // Update aggregate ratings
            $this->db->execute(
                "INSERT INTO ratings (student_id, total_reviews, total_rating, average_rating)
                 VALUES (?, 1, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   total_reviews  = total_reviews + 1,
                   total_rating   = total_rating + ?,
                   average_rating = (total_rating + ?) / (total_reviews + 1)",
                "ididd",
                [
                    (int)$data['reviewee_id'],
                    (float)$data['rating'],
                    (float)$data['rating'],
                    (float)$data['rating'],
                    (float)$data['rating'],
                ]
            );

            $this->db->commit();
            return $reviewId;
        } catch (Exception $e) {
            $this->db->rollback();
            return 0;
        }
    }

    /** Check if user already reviewed a transaction */
    public function hasReviewed(int $txnId, int $reviewerId, string $type): bool {
        $count = $this->db->fetchValue(
            "SELECT COUNT(*) FROM reviews
             WHERE transaction_id=? AND reviewer_id=? AND review_type=?",
            "iis", [$txnId, $reviewerId, $type]
        );
        return (int)$count > 0;
    }

    /** Get reviews for a user (as reviewee) */
    public function getForUser(int $userId, int $limit = 20): array {
        return $this->db->fetchAll(
            "SELECT r.*, s.name AS reviewer_name, s.profile_picture AS reviewer_pic,
                    s.department AS reviewer_dept,
                    l.title AS listing_title
             FROM reviews r
             JOIN students s ON s.id = r.reviewer_id
             JOIN listings l ON l.id = r.listing_id
             WHERE r.reviewee_id=? AND r.is_visible=1
             ORDER BY r.created_at DESC
             LIMIT ?",
            "ii", [$userId, $limit]
        );
    }

    /** Get reviews for a listing */
    public function getForListing(int $listingId, int $limit = 10): array {
        return $this->db->fetchAll(
            "SELECT r.*, s.name AS reviewer_name, s.profile_picture AS reviewer_pic, s.department AS reviewer_dept
             FROM reviews r
             JOIN students s ON s.id = r.reviewer_id
             WHERE r.listing_id=? AND r.is_visible=1
             ORDER BY r.created_at DESC
             LIMIT ?",
            "ii", [$listingId, $limit]
        );
    }

    /** Get user rating summary */
    public function getRatingSummary(int $userId): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM ratings WHERE student_id=?",
            "i", [$userId]
        );
    }

    /** Admin: get all reviews */
    public function adminGetAll(int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        return $this->db->fetchAll(
            "SELECT r.*, 
                    reviewer.name AS reviewer_name,
                    reviewee.name AS reviewee_name,
                    l.title AS listing_title
             FROM reviews r
             JOIN students reviewer ON reviewer.id = r.reviewer_id
             JOIN students reviewee ON reviewee.id = r.reviewee_id
             JOIN listings l ON l.id = r.listing_id
             ORDER BY r.created_at DESC
             LIMIT ? OFFSET ?",
            "ii", [$perPage, $offset]
        );
    }

    /** Admin: toggle review visibility */
    public function toggleVisibility(int $id): bool {
        return $this->db->execute(
            "UPDATE reviews SET is_visible = NOT is_visible WHERE id=?",
            "i", [$id]
        ) > 0;
    }

    /** Admin: delete review */
    public function adminDelete(int $id): bool {
        return $this->db->execute("DELETE FROM reviews WHERE id=?", "i", [$id]) > 0;
    }

    /** Count all reviews */
    public function countAll(): int {
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM reviews");
    }

    /** Get rating distribution for a user */
    public function getRatingDistribution(int $userId): array {
        return $this->db->fetchAll(
            "SELECT rating, COUNT(*) AS count
             FROM reviews WHERE reviewee_id=? AND is_visible=1
             GROUP BY rating ORDER BY rating DESC",
            "i", [$userId]
        );
    }
}
