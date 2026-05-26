<?php
namespace App\Repositories;

use App\Config\Database;
use PDO;

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // ── Queries ───────────────────────────────────────────────────────────

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, phone, role, is_active, avatar, address, created_at, updated_at
             FROM users WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = :email LIMIT 1"
        );
        $stmt->execute([':email' => strtolower(trim($email))]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findAll(array $options = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($options['search'])) {
            $where[]           = "(name LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $options['search'] . '%';
        }

        if (isset($options['role'])) {
            $where[]        = "role = :role";
            $params[':role'] = $options['role'];
        }

        if (isset($options['is_active'])) {
            $where[]           = "is_active = :is_active";
            $params[':is_active'] = (int)$options['is_active'];
        }

        $limit  = (int)($options['limit']  ?? 50);
        $offset = (int)($options['offset'] ?? 0);
        $order  = in_array($options['order'] ?? '', ['name','email','created_at'])
                  ? $options['order'] : 'created_at';
        $dir    = ($options['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT u.id, u.name, u.email, u.phone, u.role, u.is_active, u.avatar,
                       u.created_at,
                       COUNT(o.id) AS total_orders,
                       COALESCE(SUM(o.total),0) AS total_spent
                FROM users u
                LEFT JOIN orders o ON o.user_id = u.id AND o.status != 'cancelled'
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.id
                ORDER BY u.$order $dir
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(array $options = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($options['search'])) {
            $where[]           = "(name LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $options['search'] . '%';
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM users WHERE " . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // ── Mutations ─────────────────────────────────────────────────────────

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password, phone, role, is_active, created_at, updated_at)
             VALUES (:name, :email, :password, :phone, :role, 1, NOW(), NOW())"
        );
        $stmt->execute([
            ':name'     => $data['name'],
            ':email'    => strtolower(trim($data['email'])),
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':phone'    => $data['phone'] ?? null,
            ':role'     => $data['role'] ?? 'customer',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = ['name','phone','address','avatar'];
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
            "UPDATE users SET " . implode(', ', $sets) . " WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET password = :pw, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([
            ':pw' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            ':id' => $id,
        ]);
    }

    public function setPasswordResetToken(int $id, string $token, string $expires): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET reset_token = :token, reset_token_expires = :expires WHERE id = :id"
        );
        return $stmt->execute([':token' => $token, ':expires' => $expires, ':id' => $id]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE reset_token = :token AND reset_token_expires > NOW() LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function clearResetToken(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET reset_token = NULL, reset_token_expires = NULL WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET is_active = NOT is_active, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([':role' => $role, ':id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM users WHERE email = :email AND id != :exclude"
        );
        $stmt->execute([':email' => strtolower(trim($email)), ':exclude' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}