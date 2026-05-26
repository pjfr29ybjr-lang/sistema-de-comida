<?php
// ============================================================
// File: backend/models/Cart.php
// Purpose: Cart model — per-user cart management
// ============================================================

class Cart
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT ci.id, ci.quantity, ci.food_id, ci.created_at,
                   f.name, f.price, f.image, f.slug,
                   (f.price * ci.quantity) AS subtotal
            FROM cart_items ci
            INNER JOIN foods f ON f.id = ci.food_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.created_at DESC
        ');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getTotal(int $userId): float
    {
        $stmt = $this->db->prepare('
            SELECT COALESCE(SUM(f.price * ci.quantity), 0)
            FROM cart_items ci
            INNER JOIN foods f ON f.id = ci.food_id
            WHERE ci.user_id = :user_id
        ');
        $stmt->execute([':user_id' => $userId]);
        return (float)$stmt->fetchColumn();
    }

    public function add(int $userId, int $foodId, int $quantity = 1): bool
    {
        // Upsert: if exists increment, else insert
        $stmt = $this->db->prepare('
            INSERT INTO cart_items (user_id, food_id, quantity)
            VALUES (:user_id, :food_id, :quantity)
            ON DUPLICATE KEY UPDATE quantity = quantity + :quantity
        ');
        return $stmt->execute([
            ':user_id'  => $userId,
            ':food_id'  => $foodId,
            ':quantity' => $quantity,
        ]);
    }

    public function updateQuantity(int $userId, int $foodId, int $quantity): bool
    {
        if ($quantity <= 0) {
            return $this->remove($userId, $foodId);
        }
        $stmt = $this->db->prepare('
            UPDATE cart_items SET quantity = :qty
            WHERE user_id = :user_id AND food_id = :food_id
        ');
        return $stmt->execute([':qty' => $quantity, ':user_id' => $userId, ':food_id' => $foodId]);
    }

    public function remove(int $userId, int $foodId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM cart_items WHERE user_id = :user_id AND food_id = :food_id');
        return $stmt->execute([':user_id' => $userId, ':food_id' => $foodId]);
    }

    public function clear(int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM cart_items WHERE user_id = :user_id');
        return $stmt->execute([':user_id' => $userId]);
    }

    public function count(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}