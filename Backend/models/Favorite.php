<?php
// ============================================================
// File: backend/models/Favorite.php
// Purpose: Favorites model — toggle and list per user
// ============================================================

class Favorite
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT fav.id, fav.food_id, fav.created_at,
                   f.name, f.price, f.image, f.rating, f.slug,
                   c.name AS category_name, r.name AS restaurant_name
            FROM favorites fav
            INNER JOIN foods f ON f.id = fav.food_id
            INNER JOIN categories c ON c.id = f.category_id
            INNER JOIN restaurants r ON r.id = f.restaurant_id
            WHERE fav.user_id = :user_id
            ORDER BY fav.created_at DESC
        ');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function toggle(int $userId, int $foodId): array
    {
        $stmt = $this->db->prepare('SELECT id FROM favorites WHERE user_id = :u AND food_id = :f LIMIT 1');
        $stmt->execute([':u' => $userId, ':f' => $foodId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $this->db->prepare('DELETE FROM favorites WHERE id = :id')->execute([':id' => $existing['id']]);
            return ['action' => 'removed'];
        }

        $this->db->prepare('INSERT INTO favorites (user_id, food_id) VALUES (:u, :f)')
            ->execute([':u' => $userId, ':f' => $foodId]);
        return ['action' => 'added'];
    }

    public function isFavorite(int $userId, int $foodId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM favorites WHERE user_id = :u AND food_id = :f LIMIT 1');
        $stmt->execute([':u' => $userId, ':f' => $foodId]);
        return (bool)$stmt->fetch();
    }

    public function getUserFoodIds(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT food_id FROM favorites WHERE user_id = :u');
        $stmt->execute([':u' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}