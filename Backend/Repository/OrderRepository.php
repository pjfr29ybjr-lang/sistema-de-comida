<?php
namespace App\Repositories;

use App\Config\Database;
use PDO;

class OrderRepository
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
            "SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return null;

        $order['items'] = $this->getOrderItems($id);
        return $order;
    }

    public function findByUser(int $userId, array $options = []): array
    {
        $limit  = min((int)($options['limit']  ?? 10), 50);
        $offset = (int)($options['offset'] ?? 0);

        $stmt = $this->db->prepare(
            "SELECT o.* FROM orders o WHERE o.user_id = :uid
             ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':uid',    $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orders as &$o) {
            $o['items'] = $this->getOrderItems($o['id']);
        }
        return $orders;
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function findAllWithDetails(array $filters = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[]          = "o.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['from'])) {
            $where[]        = "DATE(o.created_at) >= :from";
            $params[':from'] = $filters['from'];
        }

        if (!empty($filters['to'])) {
            $where[]      = "DATE(o.created_at) <= :to";
            $params[':to'] = $filters['to'];
        }

        if (!empty($filters['user_id'])) {
            $where[]           = "o.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }

        $limit  = min((int)($filters['limit']  ?? 50), 500);
        $offset = (int)($filters['offset'] ?? 0);

        $sql = "SELECT o.*, u.name AS user_name, u.email AS user_email,
                       GROUP_CONCAT(f.name ORDER BY f.name SEPARATOR ', ') AS items_summary
                FROM orders o
                LEFT JOIN users u ON u.id = o.user_id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN foods f ON f.id = oi.food_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY o.id
                ORDER BY o.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function revenueByDay(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT DATE(created_at) AS date,
                    COUNT(*) AS total_orders,
                    SUM(total) AS total_revenue
             FROM orders
             WHERE status NOT IN ('cancelled','pending')
               AND DATE(created_at) BETWEEN :from AND :to
             GROUP BY DATE(created_at)
             ORDER BY date ASC"
        );
        $stmt->execute([':from' => $from, ':to' => $to]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDashboardStats(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status NOT IN ('cancelled') THEN total ELSE 0 END) AS total_revenue,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) AS orders_today,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_orders,
                COUNT(CASE WHEN status = 'preparing' THEN 1 END) AS preparing_orders,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) AS cancelled_orders
             FROM orders"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ── Order lifecycle ───────────────────────────────────────────────────

    public function create(array $data, array $items): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO orders (user_id, total, status, payment_method, delivery_address,
                                     delivery_notes, created_at, updated_at)
                 VALUES (:user_id, :total, 'pending', :payment_method, :delivery_address,
                         :delivery_notes, NOW(), NOW())"
            );
            $stmt->execute([
                ':user_id'          => $data['user_id'],
                ':total'            => $data['total'],
                ':payment_method'   => $data['payment_method'] ?? 'cash',
                ':delivery_address' => $data['delivery_address'],
                ':delivery_notes'   => $data['delivery_notes'] ?? null,
            ]);
            $orderId = (int)$this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                "INSERT INTO order_items (order_id, food_id, quantity, unit_price, subtotal)
                 VALUES (:order_id, :food_id, :quantity, :unit_price, :subtotal)"
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    ':order_id'   => $orderId,
                    ':food_id'    => $item['food_id'],
                    ':quantity'   => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':subtotal'   => $item['unit_price'] * $item['quantity'],
                ]);
            }

            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE orders SET status = :status, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public function cancel(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE orders SET status = 'cancelled', updated_at = NOW()
             WHERE id = :id AND user_id = :uid AND status IN ('pending','confirmed')"
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function getOrderItems(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.*, f.name AS food_name, f.image AS food_image
             FROM order_items oi
             LEFT JOIN foods f ON f.id = oi.food_id
             WHERE oi.order_id = :order_id"
        );
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}