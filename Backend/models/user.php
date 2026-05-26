<?php
// ============================================================
// File: backend/models/User.php
// Purpose: User model — all DB interactions for users table
// ============================================================

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, role, phone, address, avatar, is_active, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE email = :email AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, role, phone, address)
             VALUES (:name, :email, :password, :role, :phone, :address)'
        );
        $stmt->execute([
            ':name'     => $data['name'],
            ':email'    => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role'     => $data['role']    ?? 'client',
            ':phone'    => $data['phone']   ?? null,
            ':address'  => $data['address'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        $allowed = ['name', 'phone', 'address', 'avatar'];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($fields)) return false;

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        return $this->db->prepare($sql)->execute($params);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password = :pw WHERE id = :id');
        return $stmt->execute([':pw' => password_hash($newPassword, PASSWORD_BCRYPT), ':id' => $id]);
    }

    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1'
        );
        $stmt->execute([':email' => $email, ':id' => $excludeId]);
        return (bool)$stmt->fetch();
    }

    public function all(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            'SELECT id, name, email, role, phone, is_active, created_at
             FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function toggleActive(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function setResetToken(string $email, string $token): bool
    {
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $stmt = $this->db->prepare(
            'UPDATE users SET reset_token = :token, reset_expires = :expires WHERE email = :email'
        );
        return $stmt->execute([':token' => $token, ':expires' => $expires, ':email' => $email]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE reset_token = :token AND reset_expires > NOW() LIMIT 1'
        );
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public function clearResetToken(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET reset_token = NULL, reset_expires = NULL WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}