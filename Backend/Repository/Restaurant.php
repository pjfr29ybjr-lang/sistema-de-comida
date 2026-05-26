<?php
// ============================================================
// File: backend/models/Restaurant.php
// Purpose: Restaurants model
// ============================================================

class Restaurant
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT * FROM restaurants WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM restaurants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $slug = Sanitizer::slug($data['name']);
        $stmt = $this->db->prepare(
            'INSERT INTO restaurants (name, slug, description, address, phone, logo)
             VALUES (:name, :slug, :description, :address, :phone, :logo)'
        );
        $stmt->execute([
            ':name'        => $data['name'],
            ':slug'        => $slug,
            ':description' => $data['description'] ?? null,
            ':address'     => $data['address']     ?? null,
            ':phone'       => $data['phone']        ?? null,
            ':logo'        => $data['logo']         ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE restaurants SET name=:name, description=:description, address=:address,
             phone=:phone, logo=:logo, is_open=:is_open WHERE id=:id'
        );
        return $stmt->execute([
            ':name'        => $data['name'],
            ':description' => $data['description'] ?? null,
            ':address'     => $data['address']     ?? null,
            ':phone'       => $data['phone']        ?? null,
            ':logo'        => $data['logo']         ?? null,
            ':is_open'     => $data['is_open']      ?? 1,
            ':id'          => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE restaurants SET is_active = 0 WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}