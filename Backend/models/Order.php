<?php
// ============================================================
// File: backend/models/Order.php
// Purpose: Orders model — checkout, status, history
// ============================================================

class Order
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getWithItems(int $orderId): ?array
    {
        $order = $this->findById($orderId);
        if (!$order) return null;

        $stmt = $this->db->prepare('
            SELECT oi.*, f.name AS food_name, f.image AS food_image
            FROM order_items oi
            INNER JOIN foods f ON f.id = oi.food_id
            WHERE oi.order_id = :order_id
        ');
        $stmt->execute([':order_id' => $orderId]);
        $order['items'] = $stmt->fetchAll();
        return $order;
    }

    public function getByUser(int $userId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt   = $this->db->prepare('
            SELECT * FROM orders WHERE user_id = :user_id
            ORDER BY created_at DESC LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':user_id', $userId,  PDO::PARAM_INT);
        $stmt->bindValue(':limit',   $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset',  $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function all(int $page = 1, int $perPage = 20, string $status = ''): array
    {
        $offset = ($page - 1) * $perPage;
        $where  = $status ? 'WHERE o.status = :status' : '';
        $params = $status ? [':status' => $status] : [];

        $sql = "
            SELECT o.*, u.name AS user_name, u.email AS user_email
            FROM orders o
            INNER JOIN users u ON u.id = o.user_id
            {$where}
            ORDER BY o.created_at DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(int $userId, array $cartItems, string $address, string $payment = 'cash', string $notes = ''): int
    {
        $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                INSERT INTO orders (user_id, total, delivery_address, payment_method, notes)
                VALUES (:user_id, :total, :address, :payment, :notes)
            ');
            $stmt->execute([
                ':user_id' => $userId,
                ':total'   => $total,
                ':address' => $address,
                ':payment' => $payment,
                ':notes'   => $notes,
            ]);
            $orderId = (int)$this->db->lastInsertId();

            $itemStmt = $this->db->prepare('
                INSERT INTO order_items (order_id, food_id, quantity, unit_price, subtotal)
                VALUES (:order_id, :food_id, :qty, :price, :subtotal)
            ');
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':food_id'  => $item['food_id'],
                    ':qty'      => $item['quantity'],
                    ':price'    => $item['price'],
                    ':subtotal' => $item['price'] * $item['quantity'],
                ]);
            }

            $this->db->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $orderId, string $status): bool
    {
        $validStatuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
        if (!in_array($status, $validStatuses, true)) return false;

        $delivered = $status === 'delivered' ? ', delivered_at = NOW()' : '';
        $stmt = $this->db->prepare("UPDATE orders SET status = :status {$delivered} WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $orderId]);
    }

    public function stats(): array
    {
        $row = $this->db->query('
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(total), 0) AS total_revenue,
                COUNT(CASE WHEN status = "pending" THEN 1 END)           AS pending,
                COUNT(CASE WHEN status = "delivered" THEN 1 END)         AS delivered,
                COUNT(CASE WHEN status = "cancelled" THEN 1 END)         AS cancelled,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) AS today_orders,
                COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total ELSE 0 END), 0) AS today_revenue
            FROM orders
        ')->fetch();

        $users     = $this->db->query('SELECT COUNT(*) FROM users WHERE role = "client"')->fetchColumn();
        $foods     = $this->db->query('SELECT COUNT(*) FROM foods')->fetchColumn();

        return array_merge($row, ['total_users' => (int)$users, 'total_foods' => (int)$foods]);
    }

    public function revenueByDay(int $days = 7): array
    {
        $stmt = $this->db->prepare('
            SELECT DATE(created_at) AS day, COALESCE(SUM(total),0) AS revenue, COUNT(*) AS orders
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
              AND status != "cancelled"
            GROUP BY DATE(created_at)
            ORDER BY day ASC
        ');
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}