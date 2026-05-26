<?php
// ============================================================
// File: backend/models/Food.php
// Purpose: Foods model — CRUD + search + filter by category
// ============================================================

class Food
{
    private PDO $db;

    private string $baseSelect = '
        SELECT f.id, f.name, f.slug, f.description, f.price, f.image,
               f.rating, f.is_available, f.is_featured, f.created_at,
               c.id AS category_id, c.name AS category_name,
               r.id AS restaurant_id, r.name AS restaurant_name
        FROM foods f
        INNER JOIN categories c ON c.id = f.category_id
        INNER JOIN restaurants r ON r.id = f.restaurant_id
    ';

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect . ' WHERE f.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect . ' WHERE f.slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public function all(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[]                 = 'f.category_id = :category_id';
            $params[':category_id']  = (int)$filters['category_id'];
        }

        if (!empty($filters['restaurant_id'])) {
            $where[]                   = 'f.restaurant_id = :restaurant_id';
            $params[':restaurant_id']  = (int)$filters['restaurant_id'];
        }

        if (isset($filters['is_available'])) {
            $where[]                  = 'f.is_available = :is_available';
            $params[':is_available']  = (int)$filters['is_available'];
        }

        if (isset($filters['is_featured'])) {
            $where[]                 = 'f.is_featured = :is_featured';
            $params[':is_featured']  = (int)$filters['is_featured'];
        }

        if (!empty($filters['search'])) {
            $where[]             = '(f.name LIKE :search OR f.description LIKE :search)';
            $params[':search']   = '%' . $filters['search'] . '%';
        }

        $orderMap = ['name' => 'f.name', 'price' => 'f.price', 'rating' => 'f.rating', 'created_at' => 'f.created_at'];
        $order    = $orderMap[$filters['order_by'] ?? ''] ?? 'f.created_at';
        $dir      = ($filters['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

        $limit  = max(1, min(100, (int)($filters['limit']  ?? 20)));
        $offset = max(0, ((int)($filters['page'] ?? 1) - 1) * $limit);

        $sql = $this->baseSelect
             . ' WHERE ' . implode(' AND ', $where)
             . " ORDER BY {$order} {$dir}"
             . ' LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(array $filters = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[]                 = 'f.category_id = :category_id';
            $params[':category_id']  = (int)$filters['category_id'];
        }
        if (!empty($filters['search'])) {
            $where[]           = '(f.name LIKE :search OR f.description LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql  = 'SELECT COUNT(*) FROM foods f WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $slug = $this->uniqueSlug(Sanitizer::slug($data['name']));
        $stmt = $this->db->prepare(
            'INSERT INTO foods (category_id, restaurant_id, name, slug, description, price, image, is_available, is_featured)
             VALUES (:category_id, :restaurant_id, :name, :slug, :description, :price, :image, :is_available, :is_featured)'
        );
        $stmt->execute([
            ':category_id'   => $data['category_id'],
            ':restaurant_id' => $data['restaurant_id'],
            ':name'          => $data['name'],
            ':slug'          => $slug,
            ':description'   => $data['description'] ?? null,
            ':price'         => $data['price'],
            ':image'         => $data['image']        ?? null,
            ':is_available'  => $data['is_available'] ?? 1,
            ':is_featured'   => $data['is_featured']  ?? 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];
        $allowed = ['category_id', 'restaurant_id', 'name', 'description', 'price', 'image', 'is_available', 'is_featured'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[]        = "{$f} = :{$f}";
                $params[":{$f}"] = $data[$f];
            }
        }
        if (empty($fields)) return false;

        $sql = 'UPDATE foods SET ' . implode(', ', $fields) . ' WHERE id = :id';
        return $this->db->prepare($sql)->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM foods WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function featured(int $limit = 8): array
    {
        return $this->all(['is_featured' => 1, 'is_available' => 1, 'limit' => $limit]);
    }

    private function uniqueSlug(string $base): string
    {
        $slug  = $base;
        $count = 0;
        while (true) {
            $stmt = $this->db->prepare('SELECT id FROM foods WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
            if (!$stmt->fetch()) break;
            $slug = $base . '-' . (++$count);
        }
        return $slug;
    }
}