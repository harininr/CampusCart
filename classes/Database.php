<?php
/**
 * CampusCart – Database Singleton Class
 * Wraps mysqli with prepared statement helpers
 */

require_once __DIR__ . '/../config/database.php';

class Database {
    private static ?Database $instance = null;
    private mysqli $conn;

    private function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $this->conn->set_charset(DB_CHARSET);
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): mysqli {
        return $this->conn;
    }

    /**
     * Execute a prepared query and return the statement
     * Usage: $stmt = $db->query("SELECT * FROM students WHERE id = ?", "i", [$id]);
     */
    public function query(string $sql, string $types = '', array $params = []): mysqli_stmt {
        $stmt = $this->conn->prepare($sql);

        if (!empty($types) && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        return $stmt;
    }

    /**
     * Fetch all rows as associative array
     */
    public function fetchAll(string $sql, string $types = '', array $params = []): array {
        $stmt   = $this->query($sql, $types, $params);
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Fetch single row as associative array
     */
    public function fetchOne(string $sql, string $types = '', array $params = []): ?array {
        $stmt   = $this->query($sql, $types, $params);
        $result = $stmt->get_result();
        $row    = $result->fetch_assoc();
        return $row ?: null;
    }

    /**
     * Fetch a single value (scalar)
     */
    public function fetchValue(string $sql, string $types = '', array $params = []): mixed {
        $row = $this->fetchOne($sql, $types, $params);
        return $row ? reset($row) : null;
    }

    /**
     * Insert and return last insert ID
     */
    public function insert(string $sql, string $types = '', array $params = []): int {
        $this->query($sql, $types, $params);
        return (int) $this->conn->insert_id;
    }

    /**
     * Update/Delete and return affected rows
     */
    public function execute(string $sql, string $types = '', array $params = []): int {
        $stmt = $this->query($sql, $types, $params);
        return $stmt->affected_rows;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction(): void {
        $this->conn->begin_transaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): void {
        $this->conn->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback(): void {
        $this->conn->rollback();
    }

    /**
     * Escape string (use sparingly; prefer prepared statements)
     */
    public function escape(string $value): string {
        return $this->conn->real_escape_string($value);
    }

    /**
     * Get last error
     */
    public function getError(): string {
        return $this->conn->error;
    }

    // Prevent cloning and unserialization of the Singleton
    private function __clone() {}
    public function __wakeup() { throw new Exception("Cannot unserialize singleton"); }
}
