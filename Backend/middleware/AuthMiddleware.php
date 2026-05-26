<?php
// ============================================================
// File: backend/middleware/AuthMiddleware.php
// Purpose: Validate JWT token and inject user context
// ============================================================

class AuthMiddleware
{
    private static ?array $currentUser = null;

    public static function handle(): array
    {
        $token = Jwt::fromRequest();

        if (!$token) {
            Response::unauthorized('Token de autenticação não fornecido.');
        }

        $payload = Jwt::decode($token);

        if (!$payload) {
            Response::unauthorized('Token inválido ou expirado.');
        }

        self::$currentUser = $payload;
        return $payload;
    }

    public static function user(): ?array
    {
        return self::$currentUser;
    }

    public static function userId(): int
    {
        return (int)(self::$currentUser['sub'] ?? 0);
    }

    public static function userRole(): string
    {
        return self::$currentUser['role'] ?? 'client';
    }
}