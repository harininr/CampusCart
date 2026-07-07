<?php
/**
 * CampusCart – User (Student) Model
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../config/constants.php';

class User {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Find student by ID */
    public function findById(int $id): ?array {
        return $this->db->fetchOne(
            "SELECT s.*, r.average_rating, r.total_reviews
             FROM students s
             LEFT JOIN ratings r ON r.student_id = s.id
             WHERE s.id = ? AND s.is_active = 1",
            "i", [$id]
        );
    }

    /** Find student by email */
    public function findByEmail(string $email): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM students WHERE email = ?",
            "s", [$email]
        );
    }

    /** Register a new student */
    public function register(array $data): int {
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $id = $this->db->insert(
            "INSERT INTO students (name, email, password, phone, department, year, roll_number)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            "sssssss",
            [
                $data['name'],
                $data['email'],
                $hashedPassword,
                $data['phone']       ?? null,
                $data['department']  ?? null,
                $data['year']        ?? null,
                $data['roll_number'] ?? null,
            ]
        );

        // Create initial ratings record
        if ($id > 0) {
            $this->db->insert(
                "INSERT INTO ratings (student_id) VALUES (?)",
                "i", [$id]
            );
        }

        return $id;
    }

    /** Authenticate student */
    public function authenticate(string $email, string $password): ?array {
        $student = $this->findByEmail($email);
        if (!$student || !$student['is_active']) return null;
        if (!password_verify($password, $student['password'])) return null;

        // Update last login
        $this->db->execute(
            "UPDATE students SET last_login = NOW() WHERE id = ?",
            "i", [$student['id']]
        );

        return $student;
    }

    /** Update student profile */
    public function updateProfile(int $id, array $data): bool {
        $affected = $this->db->execute(
            "UPDATE students SET name=?, phone=?, department=?, year=?, bio=?, hostel=?, updated_at=NOW()
             WHERE id=?",
            "ssssssi",
            [
                $data['name'],
                $data['phone']      ?? null,
                $data['department'] ?? null,
                $data['year']       ?? null,
                $data['bio']        ?? null,
                $data['hostel']     ?? null,
                $id
            ]
        );
        return $affected > 0;
    }

    /** Update profile picture */
    public function updateProfilePicture(int $id, string $path): bool {
        return $this->db->execute(
            "UPDATE students SET profile_picture=? WHERE id=?",
            "si", [$path, $id]
        ) > 0;
    }

    /** Change password */
    public function changePassword(int $id, string $newPassword): bool {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->db->execute(
            "UPDATE students SET password=? WHERE id=?",
            "si", [$hashed, $id]
        ) > 0;
    }

    /** Check if email already exists */
    public function emailExists(string $email): bool {
        $count = $this->db->fetchValue("SELECT COUNT(*) FROM students WHERE email=?", "s", [$email]);
        return (int)$count > 0;
    }

    /** Check if roll number exists */
    public function rollExists(string $roll): bool {
        $count = $this->db->fetchValue("SELECT COUNT(*) FROM students WHERE roll_number=?", "s", [$roll]);
        return (int)$count > 0;
    }

    /** Get all active students (for admin) */
    public function getAllStudents(int $page = 1, int $perPage = 20, string $search = ''): array {
        $offset = ($page - 1) * $perPage;
        if ($search) {
            $like = "%{$search}%";
            return $this->db->fetchAll(
                "SELECT s.*, r.average_rating, r.total_reviews,
                        (SELECT COUNT(*) FROM listings WHERE student_id = s.id AND status != 'deleted') AS listing_count
                 FROM students s
                 LEFT JOIN ratings r ON r.student_id = s.id
                 WHERE s.name LIKE ? OR s.email LIKE ? OR s.department LIKE ? OR s.roll_number LIKE ?
                 ORDER BY s.created_at DESC
                 LIMIT ? OFFSET ?",
                "ssssii", [$like, $like, $like, $like, $perPage, $offset]
            );
        }
        return $this->db->fetchAll(
            "SELECT s.*, r.average_rating, r.total_reviews,
                    (SELECT COUNT(*) FROM listings WHERE student_id = s.id AND status != 'deleted') AS listing_count
             FROM students s
             LEFT JOIN ratings r ON r.student_id = s.id
             ORDER BY s.created_at DESC
             LIMIT ? OFFSET ?",
            "ii", [$perPage, $offset]
        );
    }

    /** Count all students */
    public function countAll(string $search = ''): int {
        if ($search) {
            $like = "%{$search}%";
            return (int)$this->db->fetchValue(
                "SELECT COUNT(*) FROM students WHERE name LIKE ? OR email LIKE ? OR department LIKE ? OR roll_number LIKE ?",
                "ssss", [$like, $like, $like, $like]
            );
        }
        return (int)$this->db->fetchValue("SELECT COUNT(*) FROM students");
    }

    /** Toggle student active status */
    public function toggleStatus(int $id): bool {
        return $this->db->execute(
            "UPDATE students SET is_active = NOT is_active WHERE id=?",
            "i", [$id]
        ) > 0;
    }

    /** Get top sellers by transaction count */
    public function getTopSellers(int $limit = 10): array {
        return $this->db->fetchAll(
            "SELECT s.id, s.name, s.department, s.profile_picture,
                    r.average_rating, r.total_reviews,
                    COUNT(t.id) AS total_sales
             FROM students s
             LEFT JOIN transactions t ON t.seller_id = s.id AND t.status = 'completed'
             LEFT JOIN ratings r ON r.student_id = s.id
             WHERE s.is_active = 1
             GROUP BY s.id
             ORDER BY total_sales DESC
             LIMIT ?",
            "i", [$limit]
        );
    }
}
