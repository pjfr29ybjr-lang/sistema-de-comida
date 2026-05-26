<?php
// ============================================================
// File: backend/config/jwt.php
// Purpose: JWT token creation and validation (no external library)
// ============================================================

class Jwt
{
    private static string $secret;
    private static int    $expiration = 86400; // 24 hours

    private static function getSecret(): string
    {
        if (empty(self::$secret)) {
            self::$secret = getenv('JWT_SECRET') ?: 'food_delivery_super_secret_key_change_in_production';
        }
        return self::$secret;
    }

    // ── Encode ────────────────────────────────────────────────
    public static function encode(array $payload): string
    {
        $header  = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload['iat'] = time();
        $payload['exp'] = time() + self::$expiration;
        $payload        = self::base64UrlEncode(json_encode($payload));
        $signature      = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", self::getSecret(), true)
        );

        return "{$header}.{$payload}.{$signature}";
    }

    // ── Decode & Validate ─────────────────────────────────────
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;

        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", self::getSecret(), true)
        );

        if (!hash_equals($expectedSig, $signature)) {
            return null;
        }

        $data = json_decode(self::base64UrlDecode($payload), true);

        if (!$data || !isset($data['exp']) || $data['exp'] < time()) {
            return null;
        }

        return $data;
    }

    // ── Extract from Authorization header ─────────────────────
    public static function fromRequest(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }

    // ── Helpers ───────────────────────────────────────────────
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
    }
}