<?php
// ============================================================
// File: backend/controllers/OrderController.php
// Purpose: Checkout, order history, admin status management
// ============================================================

class OrderController
{
    private Order $order;
    private Cart  $cart;

    public function __construct()
    {
        $this->order = new Order();
        $this->cart  = new Cart();
    }

    // GET /api/orders  (user sees own, admin sees all)
    public function index(): void
    {
        $payload = AuthMiddleware::handle();
        $page    = Sanitizer::int($_GET['page']   ?? 1);
        $status  = Sanitizer::string($_GET['status'] ?? '');

        if ($payload['role'] === 'admin') {
            $orders = $this->order->all($page, 20, $status);
        } else {
            $orders = $this->order->getByUser($payload['sub'], $page);
        }

        Response::success($orders);
    }

    // GET /api/orders/:id
    public function show(int $id): void
    {
        $payload = AuthMiddleware::handle();
        $order   = $this->order->getWithItems($id);

        if (!$order) Response::notFound('Pedido não encontrado.');

        // Client can only see own orders
        if ($payload['role'] !== 'admin' && (int)$order['user_id'] !== (int)$payload['sub']) {
            Response::forbidden('Acesso negado.');
        }

        Response::success($order);
    }

    // POST /api/orders  (checkout)
    public function store(): void
    {
        $payload = AuthMiddleware::handle();
        $userId  = (int)$payload['sub'];
        $data    = Sanitizer::body();

        $v = Validator::make($data)->required('delivery_address', 'Endereço de entrega');
        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $cartItems = $this->cart->getByUser($userId);
        if (empty($cartItems)) {
            Response::error('Carrinho vazio. Adicione produtos antes de finalizar o pedido.', 400);
        }

        $orderId = $this->order->create(
            $userId,
            array_map(fn($i) => [
                'food_id'  => $i['food_id'],
                'quantity' => $i['quantity'],
                'price'    => $i['price'],
            ], $cartItems),
            Sanitizer::string($data['delivery_address']),
            Sanitizer::string($data['payment_method'] ?? 'cash'),
            Sanitizer::string($data['notes']          ?? ''),
        );

        $this->cart->clear($userId);

        $order = $this->order->getWithItems($orderId);
        Response::created($order, 'Pedido realizado com sucesso!');
    }

    // PATCH /api/orders/:id/status  [admin]
    public function updateStatus(int $id): void
    {
        AdminMiddleware::handle();

        $data   = Sanitizer::body();
        $status = Sanitizer::string($data['status'] ?? '');

        $validStatuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
        if (!in_array($status, $validStatuses, true)) {
            Response::error('Status inválido.', 422);
        }

        if (!$this->order->findById($id)) Response::notFound('Pedido não encontrado.');
        $this->order->updateStatus($id, $status);

        Response::success($this->order->getWithItems($id), 'Status atualizado.');
    }
}