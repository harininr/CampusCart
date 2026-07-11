<?php
/**
 * CampusCart – Transaction Model (Buy/Rent/Borrow Requests)
 */

require_once __DIR__ . '/Database.php';

class Transaction {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Create a new transaction request */
    public function createRequest(array $data): int {
        $this->db->beginTransaction();
        try {
            $txnId = $this->db->insert(
                "INSERT INTO transactions (listing_id, seller_id, buyer_id, transaction_type, amount, deposit_amount, message)
                 VALUES (?,?,?,?,?,?,?)",
                "iiisdds",  // wait, type is string not int
                [
                    (int)$data['listing_id'],
                    (int)$data['seller_id'],
                    (int)$data['buyer_id'],
                    $data['type'],
                    !empty($data['amount'])  ? (float)$data['amount']  : null,
                    !empty($data['deposit']) ? (float)$data['deposit'] : null,
                    $data['message'] ?? null,
                ]
            );

            // Create type-specific sub-request
            if ($data['type'] === 'rent' && $txnId > 0) {
                $days = max(1, (int)$data['total_days']);
                $this->db->insert(
                    "INSERT INTO rental_requests (transaction_id, start_date, end_date, total_days, total_amount)
                     VALUES (?,?,?,?,?)",
                    "issid",
                    [$txnId, $data['start_date'], $data['end_date'], $days, (float)$data['amount']]
                );
            } elseif ($data['type'] === 'borrow' && $txnId > 0) {
                $this->db->insert(
                    "INSERT INTO borrow_requests (transaction_id, reason, duration_days, start_date, end_date)
                     VALUES (?,?,?,?,?)",
                    "isiss",
                    [$txnId, $data['reason'] ?? null, (int)($data['duration_days'] ?? 7), $data['start_date'] ?? null, $data['end_date'] ?? null]
                );
            }

            $this->db->commit();
            return $txnId;
        } catch (Exception $e) {
            $this->db->rollback();
            return 0;
        }
    }

    /** Accept a transaction */
    public function accept(int $txnId, int $sellerId): bool {
        $txn = $this->findById($txnId);
        if (!$txn || $txn['seller_id'] != $sellerId) return false;

        $this->db->beginTransaction();
        try {
            $this->db->execute(
                "UPDATE transactions SET status='accepted', accepted_at=NOW() WHERE id=? AND seller_id=?",
                "ii", [$txnId, $sellerId]
            );

            // Update listing availability
            $newStatus = match($txn['transaction_type']) {
                'buy'    => 'sold',
                'rent'   => 'rented',
                'borrow' => 'borrowed',
                default  => 'active',
            };
            $this->db->execute(
                "UPDATE listings SET status=? WHERE id=?",
                "si", [$newStatus, $txn['listing_id']]
            );

            if ($txn['transaction_type'] === 'rent') {
                $this->db->execute(
                    "UPDATE rental_requests SET status='active' WHERE transaction_id=?",
                    "i", [$txnId]
                );
            } elseif ($txn['transaction_type'] === 'borrow') {
                $this->db->execute(
                    "UPDATE borrow_requests SET status='active', start_date=CURDATE() WHERE transaction_id=?",
                    "i", [$txnId]
                );
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /** Reject a transaction */
    public function reject(int $txnId, int $sellerId, string $reason = ''): bool {
        return $this->db->execute(
            "UPDATE transactions SET status='rejected', rejection_reason=? WHERE id=? AND seller_id=?",
            "sii", [$reason, $txnId, $sellerId]
        ) > 0;
    }

    /** Mark transaction as completed */
    public function complete(int $txnId, int $userId): bool {
        $txn = $this->findById($txnId);
        if (!$txn) return false;

        $this->db->beginTransaction();
        try {
            $this->db->execute(
                "UPDATE transactions SET status='completed', completed_at=NOW() WHERE id=?",
                "i", [$txnId]
            );

            if ($txn['transaction_type'] === 'sell' || $txn['transaction_type'] === 'buy') {
                // Keep listing as sold
            } elseif (in_array($txn['transaction_type'], ['rent', 'borrow'])) {
                // Return to active when returned
                $this->db->execute(
                    "UPDATE listings SET status='active' WHERE id=?",
                    "i", [$txn['listing_id']]
                );
                if ($txn['transaction_type'] === 'rent') {
                    $this->db->execute(
                        "UPDATE rental_requests SET status='returned', return_date=CURDATE() WHERE transaction_id=?",
                        "i", [$txnId]
                    );
                } elseif ($txn['transaction_type'] === 'borrow') {
                    $this->db->execute(
                        "UPDATE borrow_requests SET status='returned', return_date=CURDATE() WHERE transaction_id=?",
                        "i", [$txnId]
                    );
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /** Find transaction by ID */
    public function findById(int $id): ?array {
        return $this->db->fetchOne(
            "SELECT t.*,
                    l.title AS listing_title, l.listing_type,
                    s.name AS seller_name, b.name AS buyer_name
             FROM transactions t
             JOIN listings l ON l.id = t.listing_id
             JOIN students s ON s.id = t.seller_id
             JOIN students b ON b.id = t.buyer_id
             WHERE t.id=?",
            "i", [$id]
        );
    }

    /** Get transactions for a buyer */
    public function getByBuyer(int $buyerId, string $type = '', string $status = ''): array {
        $where  = ["t.buyer_id = ?"];
        $params = [(int)$buyerId];
        $types  = 'i';

        if ($type)   { $where[] = "t.transaction_type = ?"; $params[] = $type;   $types .= 's'; }
        if ($status) { $where[] = "t.status = ?";           $params[] = $status; $types .= 's'; }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        return $this->db->fetchAll(
            "SELECT t.*, l.title AS listing_title, l.listing_type,
                    s.name AS seller_name, s.profile_picture AS seller_pic,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS listing_image,
                    (SELECT COUNT(*) FROM reviews WHERE transaction_id=t.id AND reviewer_id=t.buyer_id) AS reviewed
             FROM transactions t
             JOIN listings l ON l.id = t.listing_id
             JOIN students s ON s.id = t.seller_id
             {$whereSQL}
             ORDER BY t.requested_at DESC",
            $types, $params
        );
    }

    /** Get transactions for a seller */
    public function getBySeller(int $sellerId, string $status = ''): array {
        $where  = ["t.seller_id = ?"];
        $params = [(int)$sellerId];
        $types  = 'i';

        if ($status) { $where[] = "t.status = ?"; $params[] = $status; $types .= 's'; }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        return $this->db->fetchAll(
            "SELECT t.*, l.title AS listing_title, l.listing_type,
                    b.name AS buyer_name, b.profile_picture AS buyer_pic,
                    b.department AS buyer_dept, b.year AS buyer_year,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS listing_image
             FROM transactions t
             JOIN listings l ON l.id = t.listing_id
             JOIN students b ON b.id = t.buyer_id
             {$whereSQL}
             ORDER BY t.requested_at DESC",
            $types, $params
        );
    }

    /** Get rental detail */
    public function getRentalDetail(int $txnId): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM rental_requests WHERE transaction_id=?",
            "i", [$txnId]
        );
    }

    /** Get borrow detail */
    public function getBorrowDetail(int $txnId): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM borrow_requests WHERE transaction_id=?",
            "i", [$txnId]
        );
    }

    /** Check if student already has a pending/accepted request for a listing */
    public function hasPendingRequest(int $buyerId, int $listingId): bool {
        $count = $this->db->fetchValue(
            "SELECT COUNT(*) FROM transactions
             WHERE buyer_id=? AND listing_id=? AND status IN ('pending','accepted')",
            "ii", [$buyerId, $listingId]
        );
        return (int)$count > 0;
    }

    /** Get all transactions for admin */
    public function adminGetAll(int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        return $this->db->fetchAll(
            "SELECT t.*, l.title AS listing_title, l.listing_type,
                    s.name AS seller_name, b.name AS buyer_name
             FROM transactions t
             JOIN listings l ON l.id = t.listing_id
             JOIN students s ON s.id = t.seller_id
             JOIN students b ON b.id = t.buyer_id
             ORDER BY t.requested_at DESC
             LIMIT ? OFFSET ?",
            "ii", [$perPage, $offset]
        );
    }

    /** Count all transactions */
    public function countAll(): int {
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM transactions");
    }

    /** Get statistics */
    public function getStats(): array {
        return [
            'total'     => $this->db->fetchValue("SELECT COUNT(*) FROM transactions"),
            'pending'   => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='pending'"),
            'completed' => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='completed'"),
            'buys'      => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE transaction_type='buy' AND status='completed'"),
            'rents'     => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE transaction_type='rent' AND status='completed'"),
            'borrows'   => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE transaction_type='borrow' AND status='completed'"),
        ];
    }

    /** Monthly transactions for charts */
    public function getMonthlyStats(int $months = 6): array {
        return $this->db->fetchAll(
            "SELECT DATE_FORMAT(requested_at, '%Y-%m') AS month,
                    COUNT(*) AS total,
                    SUM(CASE WHEN transaction_type='buy'    THEN 1 ELSE 0 END) AS buys,
                    SUM(CASE WHEN transaction_type='rent'   THEN 1 ELSE 0 END) AS rents,
                    SUM(CASE WHEN transaction_type='borrow' THEN 1 ELSE 0 END) AS borrows
             FROM transactions
             WHERE requested_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY month
             ORDER BY month ASC",
            "i", [$months]
        );
    }
}
