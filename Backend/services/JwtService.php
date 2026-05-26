<?php
// ============================================================
// File: backend/services/JwtService.php
// Purpose: Service wrapper around Jwt config class
// ============================================================

class JwtService
{
    public static function generateToken(array $user): string
    {
        return Jwt::encode([
            'sub'   => $user['id'],
            'role'  => $user['role'],
            'name'  => $user['name'],
            'email' => $user['email'],
        ]);
    }

    public static function validateToken(string $token): ?array
    {
        return Jwt::decode($token);
    }

    public static function getTokenFromRequest(): ?string
    {
        return Jwt::fromRequest();
    }
}