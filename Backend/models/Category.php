<?php
// ============================================================
// File: backend/models/Category.php
// Purpose: Categories model
// ============================================================

class Category
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT * FROM categories WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $slug = Sanitizer::slug($data['name']);
        $stmt = $this->db->prepare(
            'INSERT INTO categories (name, slug, icon, description) VALUES (:name, :slug, :icon, :description)'
        );
        $stmt->execute([
            ':name'        => $data['name'],
            ':slug'        => $slug,
            ':icon'        => $data['icon']        ?? null,
            ':description' => $data['description'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE categories SET name = :name, icon = :icon, description = :description WHERE id = :id'
        );
        return $stmt->execute([
            ':name'        => $data['name'],
            ':icon'        => $data['icon']        ?? null,
            ':description' => $data['description'] ?? null,
            ':id'          => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE categories SET is_active = 0 WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}