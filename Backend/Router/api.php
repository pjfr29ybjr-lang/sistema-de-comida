<?php
// ============================================================
// File: backend/routes/api.php
// Purpose: Central REST router — dispatches to controllers
// ============================================================

class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->routes[] = ['GET', $pattern, $handler];
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->routes[] = ['POST', $pattern, $handler];
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->routes[] = ['PUT', $pattern, $handler];
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->routes[] = ['DELETE', $pattern, $handler];
    }

    public function patch(string $pattern, callable $handler): void
    {
        $this->routes[] = ['PATCH', $pattern, $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        foreach ($this->routes as [$routeMethod, $pattern, $handler]) {
            if ($routeMethod !== $method) continue;

            $regex = preg_replace('/\/:([^\/]+)/', '/(\d+|[^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';

            if (preg_match($regex, $uri, $matches)) {
                array_shift($matches);
                $params = array_map('intval', $matches);
                call_user_func_array($handler, $params);
                return;
            }
        }

        Response::notFound('Rota não encontrada: ' . $method . ' ' . $uri);
    }
}

// ── Instantiate controllers ───────────────────────────────────
$auth     = new AuthController();
$food     = new FoodController();
$cat      = new CategoryController();
$cart     = new CartController();
$order    = new OrderController();
$fav      = new FavoriteController();
$user     = new UserController();
$admin    = new AdminController();
$export   = new ExportController();

$router = new Router();

// ── Auth routes ───────────────────────────────────────────────
$router->post('/api/auth/register',        fn() => $auth->register());
$router->post('/api/auth/login',           fn() => $auth->login());
$router->post('/api/auth/forgot-password', fn() => $auth->forgotPassword());
$router->post('/api/auth/reset-password',  fn() => $auth->resetPassword());
$router->get('/api/auth/me',               fn() => $auth->me());

// ── Food routes ───────────────────────────────────────────────
$router->get('/api/foods',          fn()      => $food->index());
$router->get('/api/foods/featured', fn()      => $food->featured());
$router->get('/api/foods/:id',      fn($id)   => $food->show($id));
$router->post('/api/foods',         fn()      => $food->store());
$router->put('/api/foods/:id',      fn($id)   => $food->update($id));
$router->delete('/api/foods/:id',   fn($id)   => $food->destroy($id));

// ── Category routes ───────────────────────────────────────────
$router->get('/api/categories',        fn()    => $cat->index());
$router->get('/api/categories/:id',    fn($id) => $cat->show($id));
$router->post('/api/categories',       fn()    => $cat->store());
$router->put('/api/categories/:id',    fn($id) => $cat->update($id));
$router->delete('/api/categories/:id', fn($id) => $cat->destroy($id));

// ── Cart routes ───────────────────────────────────────────────
$router->get('/api/cart',            fn()     => $cart->index());
$router->post('/api/cart',           fn()     => $cart->store());
$router->put('/api/cart/:id',        fn($id)  => $cart->update($id));
$router->delete('/api/cart/clear',   fn()     => $cart->clear());
$router->delete('/api/cart/:id',     fn($id)  => $cart->destroy($id));

// ── Order routes ──────────────────────────────────────────────
$router->get('/api/orders',               fn()    => $order->index());
$router->get('/api/orders/:id',           fn($id) => $order->show($id));
$router->post('/api/orders',              fn()    => $order->store());
$router->patch('/api/orders/:id/status',  fn($id) => $order->updateStatus($id));

// ── Favorite routes ───────────────────────────────────────────
$router->get('/api/favorites',          fn()    => $fav->index());
$router->get('/api/favorites/ids',      fn()    => $fav->ids());
$router->post('/api/favorites/:id',     fn($id) => $fav->toggle($id));

// ── User routes ───────────────────────────────────────────────
$router->get('/api/users',               fn()    => $user->index());
$router->get('/api/users/profile',       fn()    => $user->profile());
$router->put('/api/users/profile',       fn()    => $user->updateProfile());
$router->post('/api/users/change-password', fn() => $user->changePassword());
$router->patch('/api/users/:id/toggle',  fn($id) => $user->toggleActive($id));

// ── Admin routes ──────────────────────────────────────────────
$router->get('/api/admin/stats',     fn() => $admin->stats());
$router->get('/api/admin/revenue',   fn() => $admin->revenue());
$router->get('/api/admin/top-foods', fn() => $admin->topFoods());

// ── Export routes ─────────────────────────────────────────────
$router->get('/api/export/orders', fn() => $export->orders());
$router->get('/api/export/foods',  fn() => $export->foods());
$router->get('/api/export/users',  fn() => $export->users());

return $router;