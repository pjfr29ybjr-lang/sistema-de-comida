<?php
// ============================================================
// File: backend/config/app.php
// Purpose: Application constants and environment loader
// ============================================================

// ── Load .env file if exists ──────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

// ── Constants ─────────────────────────────────────────────────
define('APP_NAME',    'Food Delivery System');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     getenv('APP_ENV') ?: 'development');
define('APP_DEBUG',   APP_ENV === 'development');

define('UPLOAD_DIR',  __DIR__ . '/../storage/uploads/');
define('UPLOAD_URL',  '/backend/storage/uploads/');
define('MAX_UPLOAD',  5 * 1024 * 1024); // 5 MB

define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// ── CORS ──────────────────────────────────────────────────────
$allowedOrigins = ['http://localhost', 'http://127.0.0.1', 'http://localhost:5500', 'http://127.0.0.1:5500'];
define('ALLOWED_ORIGINS', $allowedOrigins);