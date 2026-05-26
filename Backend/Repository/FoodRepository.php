<?php
namespace App\Repositories;

use App\Config\Database;
use PDO;

class FoodRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // ── Base query fragment ───────────────────────────────────────────────

    private function baseSelect(): string
    {
        return "SELECT f.*, c.name AS category_name, c.icon AS category_icon,
                       COALESCE(AVG(r.rating), 0) AS avg_rating,
                       COUNT(DISTINCT r.id) AS review_count
                FROM foods f
                LEFT JOIN categories c ON c.id = f.category_id
                LEFT JOIN reviews r ON r.food_id = f.id";
    }

    // ── Queries ───────────────────────────────────────────────────────────

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            $this->baseSelect() . " WHERE f.id = :id GROUP BY f.id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findAll(array $options = []): array
    {
        $where  = [];
        $params = [];

        if (empty($options['include_unavailable'])) {
            $where[] = "f.is_available = 1";
        }

        if (!empty($options['category_id'])) {
            $where[]              = "f.category_id = :category_id";
            $params[':category_id'] = $options['category_id'];
        }

        if (!empty($options['search'])) {
            $where[]           = "(f.name LIKE :search OR f.description LIKE :search OR c.name LIKE :search)";
            $params[':search'] = '%' . $options['search'] . '%';
        }

        if (isset($options['min_price'])) {
            $where[]             = "f.price >= :min_price";
            $params[':min_price'] = $options['min_price'];
        }

        if (isset($options['max_price'])) {
            $where[]             = "f.price <= :max_price";
            $params[':max_price'] = $options['max_price'];
        }

        if (!empty($options['featured'])) {
            $where[] = "f.is_featured = 1";
        }

        $limit  = min((int)($options['limit']  ?? 20), 100);
        $offset = (int)($options['offset'] ?? 0);
        $order  = match($options['order'] ?? 'name') {
            'price_asc'  => "f.price ASC",
            'price_desc' => "f.price DESC",
            'rating'     => "avg_rating DESC",
            'newest'     => "f.created_at DESC",
            default      => "f.name ASC",
        };

        $sql = $this->baseSelect();
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " GROUP BY f.id ORDER BY $order LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(array $options = []): int
    {
        $where  = [];
        $params = [];

        if (empty($options['include_unavailable'])) {
            $where[] = "f.is_available = 1";
        }

        if (!empty($options['category_id'])) {
            $where[]               = "f.category_id = :category_id";
            $params[':category_id'] = $options['category_id'];
        }

        if (!empty($options['search'])) {
            $where[]           = "(f.name LIKE :search OR f.description LIKE :search)";
            $params[':search'] = '%' . $options['search'] . '%';
        }

        $sql  = "SELECT COUNT(DISTINCT f.id) FROM foods f LEFT JOIN categories c ON c.id = f.category_id";
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findRelated(int $foodId, int $categoryId, int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            $this->baseSelect() .
            " WHERE f.category_id = :cat AND f.id != :id AND f.is_available = 1
              GROUP BY f.id ORDER BY RAND() LIMIT :limit"
        );
        $stmt->bindValue(':cat',   $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':id',    $foodId,     PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit,      PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Mutations ─────────────────────────────────────────────────────────

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO foods (name, description, price, category_id, image, is_available, is_featured, prep_time, created_at, updated_at)
             VALUES (:name, :description, :price, :category_id, :image, :is_available, :is_featured, :prep_time, NOW(), NOW())"
        );
        $stmt->execute([
            ':name'         => $data['name'],
            ':description'  => $data['description']  ?? '',
            ':price'        => $data['price'],
            ':category_id'  => $data['category_id'],
            ':image'        => $data['image']         ?? null,
            ':is_available' => (int)($data['is_available'] ?? 1),
            ':is_featured'  => (int)($data['is_featured']  ?? 0),
            ':prep_time'    => $data['prep_time']     ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = ['name','description','price','category_id','image','is_available','is_featured','prep_time'];
        $sets    = [];
        $params  = [':id' => $id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $sets[]          = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($sets)) return false;

        $sets[] = "updated_at = NOW()";
        $stmt   = $this->db->prepare(
            "UPDATE foods SET " . implode(', ', $sets) . " WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    public function toggleAvailability(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE foods SET is_available = NOT is_available, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM foods WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    // ── Favorites ─────────────────────────────────────────────────────────

    public function getFavoritesByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            $this->baseSelect() .
            " INNER JOIN favorites fv ON fv.food_id = f.id
              WHERE fv.user_id = :user_id AND f.is_available = 1
              GROUP BY f.id ORDER BY fv.created_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isFavorite(int $userId, int $foodId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM favorites WHERE user_id = :uid AND food_id = :fid"
        );
        $stmt->execute([':uid' => $userId, ':fid' => $foodId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function addFavorite(int $userId, int $foodId): bool
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO favorites (user_id, food_id, created_at) VALUES (:uid, :fid, NOW())"
        );
        return $stmt->execute([':uid' => $userId, ':fid' => $foodId]);
    }

    public function removeFavorite(int $userId, int $foodId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM favorites WHERE user_id = :uid AND food_id = :fid"
        );
        return $stmt->execute([':uid' => $userId, ':fid' => $foodId]);
    }
}