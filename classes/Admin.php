<?php
/**
 * CampusCart – Admin Model
 */

require_once __DIR__ . '/Database.php';

class Admin {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Find admin by email */
    public function findByEmail(string $email): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM admins WHERE email=? AND is_active=1",
            "s", [$email]
        );
    }

    /** Find admin by ID */
    public function findById(int $id): ?array {
        return $this->db->fetchOne("SELECT * FROM admins WHERE id=?", "i", [$id]);
    }

    /** Authenticate admin */
    public function authenticate(string $email, string $password): ?array {
        $admin = $this->findByEmail($email);
        if (!$admin) return null;
        if (!password_verify($password, $admin['password'])) return null;

        $this->db->execute(
            "UPDATE admins SET last_login=NOW() WHERE id=?",
            "i", [$admin['id']]
        );
        return $admin;
    }

    /** Log an admin/student action */
    public function log(int $userId, string $userType, string $action, string $description = ''): void {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $this->db->insert(
            "INSERT INTO audit_logs (user_id, user_type, action, description, ip_address, user_agent)
             VALUES (?,?,?,?,?,?)",
            "isssss",
            [$userId, $userType, $action, $description, $ip, substr($ua, 0, 255)]
        );
    }

    /** Get audit logs */
    public function getAuditLogs(int $page = 1, int $perPage = 20): array {
        $offset = ($page - 1) * $perPage;
        return $this->db->fetchAll(
            "SELECT al.*,
                    CASE WHEN al.user_type='student' THEN s.name ELSE a.name END AS user_name
             FROM audit_logs al
             LEFT JOIN students s ON s.id=al.user_id AND al.user_type='student'
             LEFT JOIN admins   a ON a.id=al.user_id AND al.user_type='admin'
             ORDER BY al.created_at DESC
             LIMIT ? OFFSET ?",
            "ii", [$perPage, $offset]
        );
    }

    /** Count audit logs */
    public function countAuditLogs(): int {
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM audit_logs");
    }

    /** Get category CRUD */
    public function getCategories(): array {
        return $this->db->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM listings WHERE category_id=c.id AND status!='deleted') AS listing_count
             FROM categories c ORDER BY c.sort_order"
        );
    }

    /** Create category */
    public function createCategory(string $name, string $slug, string $icon, string $desc): int {
        return $this->db->insert(
            "INSERT INTO categories (name, slug, icon, description) VALUES (?,?,?,?)",
            "ssss", [$name, $slug, $icon, $desc]
        );
    }

    /** Update category */
    public function updateCategory(int $id, string $name, string $slug, string $icon, string $desc, int $active): bool {
        return $this->db->execute(
            "UPDATE categories SET name=?, slug=?, icon=?, description=?, is_active=? WHERE id=?",
            "sssiii", [$name, $slug, $icon, $desc, $active, $id]
        ) > 0;
    }

    /** Delete category */
    public function deleteCategory(int $id): bool {
        return $this->db->execute("DELETE FROM categories WHERE id=?", "i", [$id]) > 0;
    }

    /** Dashboard stats */
    public function getDashboardStats(): array {
        return [
            'total_students'    => $this->db->fetchValue("SELECT COUNT(*) FROM students WHERE is_active=1"),
            'total_listings'    => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status!='deleted'"),
            'active_listings'   => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status='active'"),
            'total_transactions'=> $this->db->fetchValue("SELECT COUNT(*) FROM transactions"),
            'completed_txns'    => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='completed'"),
            'pending_txns'      => $this->db->fetchValue("SELECT COUNT(*) FROM transactions WHERE status='pending'"),
            'total_reviews'     => $this->db->fetchValue("SELECT COUNT(*) FROM reviews"),
            'new_today'         => $this->db->fetchValue("SELECT COUNT(*) FROM students WHERE DATE(created_at)=CURDATE()"),
            'listings_today'    => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE DATE(created_at)=CURDATE()"),
        ];
    }

    /** Top categories by listing count */
    public function getTopCategories(int $limit = 5): array {
        return $this->db->fetchAll(
            "SELECT c.name, c.icon,
                    COUNT(l.id) AS total,
                    SUM(CASE WHEN l.listing_type='sell'   THEN 1 ELSE 0 END) AS sells,
                    SUM(CASE WHEN l.listing_type='rent'   THEN 1 ELSE 0 END) AS rents,
                    SUM(CASE WHEN l.listing_type='borrow' THEN 1 ELSE 0 END) AS borrows
             FROM categories c
             LEFT JOIN listings l ON l.category_id=c.id AND l.status!='deleted'
             GROUP BY c.id
             ORDER BY total DESC
             LIMIT ?",
            "i", [$limit]
        );
    }

    /** Recent registrations */
    public function getRecentStudents(int $limit = 5): array {
        return $this->db->fetchAll(
            "SELECT id, name, email, department, year, created_at FROM students
             ORDER BY created_at DESC LIMIT ?",
            "i", [$limit]
        );
    }
}
