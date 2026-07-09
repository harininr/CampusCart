<?php
/**
 * CampusCart – Listing Model
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../config/constants.php';

class Listing {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** Get marketplace listings with filters */
    public function getListings(array $filters = [], int $page = 1, int $perPage = ITEMS_PER_PAGE): array {
        $where  = ["l.status = 'active'"];
        $params = [];
        $types  = '';

        if (!empty($filters['category_id'])) {
            $where[]  = "l.category_id = ?";
            $params[] = (int)$filters['category_id'];
            $types   .= 'i';
        }

        if (!empty($filters['listing_type'])) {
            $where[]  = "l.listing_type = ?";
            $params[] = $filters['listing_type'];
            $types   .= 's';
        }

        if (!empty($filters['condition_type'])) {
            $where[]  = "l.condition_type = ?";
            $params[] = $filters['condition_type'];
            $types   .= 's';
        }

        if (!empty($filters['min_price'])) {
            $where[]  = "l.price >= ?";
            $params[] = (float)$filters['min_price'];
            $types   .= 'd';
        }

        if (!empty($filters['max_price'])) {
            $where[]  = "l.price <= ?";
            $params[] = (float)$filters['max_price'];
            $types   .= 'd';
        }

        if (!empty($filters['search'])) {
            $like      = '%' . $filters['search'] . '%';
            $where[]   = "(l.title LIKE ? OR l.description LIKE ? OR s.name LIKE ? OR s.department LIKE ?)";
            $params[]  = $like; $params[] = $like; $params[] = $like; $params[] = $like;
            $types    .= 'ssss';
        }

        if (!empty($filters['exclude_student'])) {
            $where[]  = "l.student_id != ?";
            $params[] = (int)$filters['exclude_student'];
            $types   .= 'i';
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        $orderBy = match($filters['sort'] ?? 'newest') {
            'oldest'   => 'l.created_at ASC',
            'price_asc'=> 'l.price ASC',
            'price_desc'=> 'l.price DESC',
            'popular'  => 'l.views DESC',
            default    => 'l.created_at DESC',
        };

        $offset   = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;
        $types   .= 'ii';

        return $this->db->fetchAll(
            "SELECT l.*, c.name AS category_name, c.icon AS category_icon,
                    s.name AS seller_name, s.department AS seller_dept,
                    s.profile_picture AS seller_pic,
                    r.average_rating AS seller_rating,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image,
                    (SELECT COUNT(*) FROM wishlist WHERE listing_id=l.id) AS wishlist_count
             FROM listings l
             JOIN categories c ON c.id = l.category_id
             JOIN students s   ON s.id = l.student_id
             LEFT JOIN ratings r ON r.student_id = l.student_id
             {$whereSQL}
             ORDER BY {$orderBy}
             LIMIT ? OFFSET ?",
            $types, $params
        );
    }

    /** Count listings for pagination */
    public function countListings(array $filters = []): int {
        $where  = ["l.status = 'active'"];
        $params = [];
        $types  = '';

        if (!empty($filters['category_id'])) {
            $where[]  = "l.category_id = ?";
            $params[] = (int)$filters['category_id'];
            $types   .= 'i';
        }
        if (!empty($filters['listing_type'])) {
            $where[]  = "l.listing_type = ?";
            $params[] = $filters['listing_type'];
            $types   .= 's';
        }
        if (!empty($filters['search'])) {
            $like      = '%' . $filters['search'] . '%';
            $where[]   = "(l.title LIKE ? OR l.description LIKE ? OR s.name LIKE ?)";
            $params[]  = $like; $params[] = $like; $params[] = $like;
            $types    .= 'sss';
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM listings l
             JOIN students s ON s.id = l.student_id
             {$whereSQL}",
            $types, $params
        );
    }

    /** Get single listing by ID */
    public function findById(int $id): ?array {
        return $this->db->fetchOne(
            "SELECT l.*, c.name AS category_name, c.icon AS category_icon, c.slug AS category_slug,
                    s.name AS seller_name, s.email AS seller_email, s.phone AS seller_phone,
                    s.department AS seller_dept, s.year AS seller_year,
                    s.profile_picture AS seller_pic,
                    r.average_rating AS seller_rating, r.total_reviews AS seller_reviews
             FROM listings l
             JOIN categories c ON c.id = l.category_id
             JOIN students s   ON s.id = l.student_id
             LEFT JOIN ratings r ON r.student_id = l.student_id
             WHERE l.id = ?",
            "i", [$id]
        );
    }

    /** Get listing images */
    public function getImages(int $listingId): array {
        return $this->db->fetchAll(
            "SELECT * FROM listing_images WHERE listing_id=? ORDER BY is_primary DESC, sort_order ASC",
            "i", [$listingId]
        );
    }

    /** Create new listing */
    public function create(array $data, int $studentId): int {
        return $this->db->insert(
            "INSERT INTO listings
             (student_id, category_id, title, description, listing_type, condition_type,
              brand, price, rental_price_per_day, security_deposit, quantity,
              available_quantity, pickup_location, available_from, available_until, tags)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            "iisssssdddiissss",
            [
                $studentId,
                (int)$data['category_id'],
                $data['title'],
                $data['description'],
                $data['listing_type'],
                $data['condition_type'],
                $data['brand']                 ?? null,
                !empty($data['price'])          ? (float)$data['price']                  : null,
                !empty($data['rental_price'])   ? (float)$data['rental_price']           : null,
                !empty($data['security_deposit'])? (float)$data['security_deposit']      : null,
                (int)($data['quantity']         ?? 1),
                (int)($data['quantity']         ?? 1),
                $data['pickup_location']        ?? null,
                $data['available_from']         ?? null,
                $data['available_until']        ?? null,
                $data['tags']                   ?? null,
            ]
        );
    }

    /** Add listing image */
    public function addImage(int $listingId, string $path, bool $isPrimary = false, int $order = 0): int {
        return $this->db->insert(
            "INSERT INTO listing_images (listing_id, filename, is_primary, sort_order) VALUES (?,?,?,?)",
            "isii", [$listingId, $path, $isPrimary ? 1 : 0, $order]
        );
    }

    /** Update listing */
    public function update(int $id, int $studentId, array $data): bool {
        return $this->db->execute(
            "UPDATE listings SET
             category_id=?, title=?, description=?, listing_type=?, condition_type=?,
             brand=?, price=?, rental_price_per_day=?, security_deposit=?,
             quantity=?, pickup_location=?, available_from=?, available_until=?, tags=?, updated_at=NOW()
             WHERE id=? AND student_id=?",
            "isssssdddissssii",
            [
                (int)$data['category_id'],
                $data['title'],
                $data['description'],
                $data['listing_type'],
                $data['condition_type'],
                $data['brand']                  ?? null,
                !empty($data['price'])           ? (float)$data['price']                  : null,
                !empty($data['rental_price'])    ? (float)$data['rental_price']           : null,
                !empty($data['security_deposit']) ? (float)$data['security_deposit']      : null,
                (int)($data['quantity'] ?? 1),
                $data['pickup_location']         ?? null,
                $data['available_from']          ?? null,
                $data['available_until']         ?? null,
                $data['tags']                    ?? null,
                $id,
                $studentId,
            ]
        ) > 0;
    }

    /** Soft delete listing */
    public function delete(int $id, int $studentId): bool {
        return $this->db->execute(
            "UPDATE listings SET status='deleted' WHERE id=? AND student_id=?",
            "ii", [$id, $studentId]
        ) > 0;
    }

    /** Hard delete by admin */
    public function adminDelete(int $id): bool {
        return $this->db->execute("DELETE FROM listings WHERE id=?", "i", [$id]) > 0;
    }

    /** Increment view count */
    public function incrementViews(int $id): void {
        $this->db->execute("UPDATE listings SET views = views + 1 WHERE id=?", "i", [$id]);
    }

    /** Get student's own listings */
    public function getByStudent(int $studentId, string $status = ''): array {
        $where  = "WHERE l.student_id = ? AND l.status != 'deleted'";
        $params = [(int)$studentId];
        $types  = 'i';

        if ($status) {
            $where   .= " AND l.status = ?";
            $params[] = $status;
            $types   .= 's';
        }

        return $this->db->fetchAll(
            "SELECT l.*, c.name AS category_name, c.icon AS category_icon,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image,
                    (SELECT COUNT(*) FROM wishlist WHERE listing_id=l.id) AS wishlist_count
             FROM listings l
             JOIN categories c ON c.id = l.category_id
             {$where}
             ORDER BY l.created_at DESC",
            $types, $params
        );
    }

    /** Get all categories */
    public function getCategories(): array {
        return $this->db->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM listings WHERE category_id=c.id AND status='active') AS listing_count
             FROM categories c WHERE c.is_active=1 ORDER BY c.sort_order"
        );
    }

    /** Get all listings for admin */
    public function adminGetAll(int $page = 1, int $perPage = 20, string $search = '', string $status = ''): array {
        $where  = ["l.status != 'deleted'"];
        $params = [];
        $types  = '';

        if ($search) {
            $like     = "%{$search}%";
            $where[]  = "(l.title LIKE ? OR s.name LIKE ?)";
            $params[] = $like; $params[] = $like;
            $types   .= 'ss';
        }
        if ($status) {
            $where[]  = "l.status = ?";
            $params[] = $status;
            $types   .= 's';
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);
        $offset   = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;
        $types   .= 'ii';

        return $this->db->fetchAll(
            "SELECT l.*, c.name AS category_name, s.name AS seller_name,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image
             FROM listings l
             JOIN categories c ON c.id = l.category_id
             JOIN students s   ON s.id = l.student_id
             {$whereSQL}
             ORDER BY l.created_at DESC
             LIMIT ? OFFSET ?",
            $types, $params
        );
    }

    /** Get marketplace stats */
    public function getStats(): array {
        return [
            'total'    => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status != 'deleted'"),
            'active'   => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status = 'active'"),
            'sold'     => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status = 'sold'"),
            'rented'   => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status = 'rented'"),
            'borrowed' => $this->db->fetchValue("SELECT COUNT(*) FROM listings WHERE status = 'borrowed'"),
        ];
    }

    /** Get recent listings */
    public function getRecent(int $limit = 8): array {
        return $this->db->fetchAll(
            "SELECT l.*, c.name AS category_name,
                    s.name AS seller_name,
                    (SELECT filename FROM listing_images WHERE listing_id=l.id AND is_primary=1 LIMIT 1) AS primary_image
             FROM listings l
             JOIN categories c ON c.id = l.category_id
             JOIN students s ON s.id = l.student_id
             WHERE l.status = 'active'
             ORDER BY l.created_at DESC LIMIT ?",
            "i", [$limit]
        );
    }

    /** Delete image */
    public function deleteImage(int $imageId, int $listingId): bool {
        return $this->db->execute(
            "DELETE FROM listing_images WHERE id=? AND listing_id=?",
            "ii", [$imageId, $listingId]
        ) > 0;
    }
}
