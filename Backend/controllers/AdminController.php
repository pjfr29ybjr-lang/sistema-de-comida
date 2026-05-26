<?php
// ============================================================
// File: backend/controllers/AdminController.php
// Purpose: Admin dashboard — stats, revenue chart, top foods
// ============================================================

class AdminController
{
    private Order $order;
    private Food  $food;

    public function __construct()
    {
        $this->order = new Order();
        $this->food  = new Food();
    }

    // GET /api/admin/stats
    public function stats(): void
    {
        AdminMiddleware::handle();
        Response::success($this->order->stats());
    }

    // GET /api/admin/revenue
    public function revenue(): void
    {
        AdminMiddleware::handle();
        $days = Sanitizer::int($_GET['days'] ?? 7);
        $days = max(1, min(90, $days));
        Response::success($this->order->revenueByDay($days));
    }

    // GET /api/admin/top-foods
    public function topFoods(): void
    {
        AdminMiddleware::handle();
        $db   = Database::getConnection();
        $stmt = $db->query('
            SELECT f.id, f.name, f.image, f.price,
                   COALESCE(SUM(oi.quantity), 0) AS total_sold,
                   COALESCE(SUM(oi.subtotal), 0) AS total_revenue
            FROM foods f
            LEFT JOIN order_items oi ON oi.food_id = f.id
            GROUP BY f.id, f.name, f.image, f.price
            ORDER BY total_sold DESC
            LIMIT 10
        ');
        Response::success($stmt->fetchAll());
    }
}