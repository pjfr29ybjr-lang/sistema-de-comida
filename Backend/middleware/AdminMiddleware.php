<?php
// ============================================================
// File: backend/middleware/AdminMiddleware.php
// Purpose: Ensure the authenticated user has admin role
// ============================================================

class AdminMiddleware
{
    public static function handle(): array
    {
        $user = AuthMiddleware::handle();

        if (($user['role'] ?? '') !== 'admin') {
            Response::forbidden('Acesso restrito a administradores.');
        }

        return $user;
    }
}