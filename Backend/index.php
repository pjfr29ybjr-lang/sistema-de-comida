<?php
// ============================================================
// File: backend/index.php
// Purpose: API entry point — bootstraps all classes and routes
// ============================================================

declare(strict_types=1);

// ── Error handling ────────────────────────────────────────────
ini_set('display_errors', '0');
error_reporting(E_ALL);

// ── Autoload config ───────────────────────────────────────────
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/jwt.php';

// ── Autoload utils ────────────────────────────────────────────
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/utils/Validator.php';
require_once __DIR__ . '/utils/Sanitizer.php';

// ── Autoload middleware ───────────────────────────────────────
require_once __DIR__ . '/middleware/CorsMiddleware.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/AdminMiddleware.php';

// ── Autoload models ───────────────────────────────────────────
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Food.php';
require_once __DIR__ . '/models/Category.php';
require_once __DIR__ . '/models/Cart.php';
require_once __DIR__ . '/models/Order.php';
require_once __DIR__ . '/models/Favorite.php';

// ── Autoload controllers ──────────────────────────────────────
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FoodController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/CartController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/FavoriteController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/ExportController.php';

// ── Apply CORS ────────────────────────────────────────────────
CorsMiddleware::handle();

// ── Parse request ─────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Strip base path if running in subdirectory (e.g. /backend/index.php -> /api/...)
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($basePath && str_starts_with($uri, $basePath)) {
    $uri = substr($uri, strlen($basePath));
}
$uri = '/' . ltrim($uri, '/');

// ── Load routes ───────────────────────────────────────────────
$router = require_once __DIR__ . '/routes/api.php';

// ── Dispatch ──────────────────────────────────────────────────
try {
    $router->dispatch($method, $uri);
} catch (PDOException $e) {
    $message = APP_DEBUG ? $e->getMessage() : 'Erro de base de dados.';
    Response::serverError($message);
} catch (Exception $e) {
    $message = APP_DEBUG ? $e->getMessage() : 'Erro interno do servidor.';
    Response::serverError($message);
}