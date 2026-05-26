<?php
// ============================================================
// File: backend/utils/Sanitizer.php
// Purpose: Input sanitization — XSS prevention, clean strings
// Note: SQL injection is prevented via PDO prepared statements
// ============================================================

class Sanitizer
{
    public static function string(mixed $value): string
    {
        return htmlspecialchars(strip_tags(trim((string)$value)), ENT_QUOTES, 'UTF-8');
    }

    public static function int(mixed $value): int
    {
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function float(mixed $value): float
    {
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    public static function email(mixed $value): string
    {
        return strtolower(trim(filter_var((string)$value, FILTER_SANITIZE_EMAIL)));
    }

    public static function slug(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9\-]/', '-', $value);
        $value = preg_replace('/-+/', '-', $value);
        return trim($value, '-');
    }

    public static function array(array $data, array $keys): array
    {
        $clean = [];
        foreach ($keys as $key) {
            $clean[$key] = isset($data[$key]) ? self::string($data[$key]) : '';
        }
        return $clean;
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
}