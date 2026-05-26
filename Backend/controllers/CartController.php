<?php
// ============================================================
// File: backend/controllers/CartController.php
// Purpose: Cart management — add, remove, update, clear
// ============================================================

class CartController
{
    private Cart $cart;
    private Food $food;

    public function __construct()
    {
        $this->cart = new Cart();
        $this->food = new Food();
    }

    // GET /api/cart
    public function index(): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $items  = $this->cart->getByUser($userId);
        $total  = $this->cart->getTotal($userId);
        $count  = $this->cart->count($userId);

        Response::success(['items' => $items, 'total' => $total, 'count' => $count]);
    }

    // POST /api/cart
    public function store(): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $data   = Sanitizer::body();

        $v = Validator::make($data)
            ->required('food_id',  'Produto')
            ->numeric('food_id',   'Produto')
            ->numeric('quantity',  'Quantidade');

        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $foodId   = Sanitizer::int($data['food_id']);
        $quantity = max(1, Sanitizer::int($data['quantity'] ?? 1));

        if (!$this->food->findById($foodId)) Response::notFound('Produto não encontrado.');

        $this->cart->add($userId, $foodId, $quantity);

        $items = $this->cart->getByUser($userId);
        $total = $this->cart->getTotal($userId);

        Response::success(['items' => $items, 'total' => $total, 'count' => $this->cart->count($userId)], 'Produto adicionado ao carrinho.');
    }

    // PUT /api/cart/:food_id
    public function update(int $foodId): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $data   = Sanitizer::body();

        $quantity = Sanitizer::int($data['quantity'] ?? 0);
        $this->cart->updateQuantity($userId, $foodId, $quantity);

        $items = $this->cart->getByUser($userId);
        $total = $this->cart->getTotal($userId);

        Response::success(['items' => $items, 'total' => $total, 'count' => $this->cart->count($userId)], 'Carrinho atualizado.');
    }

    // DELETE /api/cart/:food_id
    public function destroy(int $foodId): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $this->cart->remove($userId, $foodId);

        $items = $this->cart->getByUser($userId);
        $total = $this->cart->getTotal($userId);

        Response::success(['items' => $items, 'total' => $total, 'count' => $this->cart->count($userId)], 'Item removido.');
    }

    // DELETE /api/cart
    public function clear(): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $this->cart->clear($userId);
        Response::success(['items' => [], 'total' => 0, 'count' => 0], 'Carrinho limpo.');
    }
}