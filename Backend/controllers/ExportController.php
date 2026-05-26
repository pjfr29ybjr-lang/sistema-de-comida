<?php
// ============================================================
// File: backend/controllers/ExportController.php
// Purpose: Export orders and foods to CSV
// ============================================================

class ExportController
{
    // GET /api/export/orders  [admin or own user]
    public function orders(): void
    {
        $payload = AuthMiddleware::handle();
        $db      = Database::getConnection();

        if ($payload['role'] === 'admin') {
            $rows = $db->query('
                SELECT o.id, u.name AS customer, u.email,
                       o.total, o.status, o.payment_method,
                       o.delivery_address, o.created_at
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                ORDER BY o.created_at DESC
            ')->fetchAll();
        } else {
            $stmt = $db->prepare('
                SELECT id, total, status, payment_method, delivery_address, created_at
                FROM orders WHERE user_id = :uid ORDER BY created_at DESC
            ');
            $stmt->execute([':uid' => $payload['sub']]);
            $rows = $stmt->fetchAll();
        }

        $this->outputCsv($rows, 'orders_' . date('Ymd') . '.csv');
    }

    // GET /api/export/foods  [admin]
    public function foods(): void
    {
        AdminMiddleware::handle();
        $db   = Database::getConnection();
        $rows = $db->query('
            SELECT f.id, f.name, c.name AS category, r.name AS restaurant,
                   f.price, f.rating, f.is_available, f.is_featured, f.created_at
            FROM foods f
            INNER JOIN categories c ON c.id = f.category_id
            INNER JOIN restaurants r ON r.id = f.restaurant_id
            ORDER BY f.created_at DESC
        ')->fetchAll();

        $this->outputCsv($rows, 'foods_' . date('Ymd') . '.csv');
    }

    // GET /api/export/users  [admin]
    public function users(): void
    {
        AdminMiddleware::handle();
        $db   = Database::getConnection();
        $rows = $db->query('
            SELECT id, name, email, role, phone, is_active, created_at FROM users ORDER BY created_at DESC
        ')->fetchAll();

        $this->outputCsv($rows, 'users_' . date('Ymd') . '.csv');
    }

    // ── Helper: stream CSV ─────────────────────────────────────
    private function outputCsv(array $rows, string $filename): void
    {
        if (empty($rows)) {
            Response::success([], 'Sem dados para exportar.');
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store');
        // BOM for Excel UTF-8 compatibility
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}