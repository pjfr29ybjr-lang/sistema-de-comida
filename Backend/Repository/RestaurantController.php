<?php
// ============================================================
// File: backend/controllers/RestaurantController.php
// Purpose: Restaurant listing (public) and CRUD (admin)
// ============================================================

class RestaurantController
{
    private Restaurant $restaurant;

    public function __construct()
    {
        $this->restaurant = new Restaurant();
    }

    public function index(): void
    {
        Response::success($this->restaurant->all());
    }

    public function show(int $id): void
    {
        $r = $this->restaurant->findById($id);
        if (!$r) Response::notFound('Restaurante não encontrado.');
        Response::success($r);
    }

    public function store(): void
    {
        AdminMiddleware::handle();
        $data = Sanitizer::body();

        $v = Validator::make($data)->required('name', 'Nome');
        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $id = $this->restaurant->create([
            'name'        => Sanitizer::string($data['name']),
            'description' => Sanitizer::string($data['description'] ?? ''),
            'address'     => Sanitizer::string($data['address']     ?? ''),
            'phone'       => Sanitizer::string($data['phone']        ?? ''),
            'logo'        => Sanitizer::string($data['logo']         ?? ''),
        ]);

        Response::created($this->restaurant->findById($id), 'Restaurante criado.');
    }

    public function update(int $id): void
    {
        AdminMiddleware::handle();
        $data = Sanitizer::body();
        if (!$this->restaurant->findById($id)) Response::notFound('Restaurante não encontrado.');

        $this->restaurant->update($id, [
            'name'        => Sanitizer::string($data['name']        ?? ''),
            'description' => Sanitizer::string($data['description'] ?? ''),
            'address'     => Sanitizer::string($data['address']     ?? ''),
            'phone'       => Sanitizer::string($data['phone']        ?? ''),
            'logo'        => Sanitizer::string($data['logo']         ?? ''),
            'is_open'     => isset($data['is_open']) ? (int)$data['is_open'] : 1,
        ]);

        Response::success($this->restaurant->findById($id), 'Restaurante atualizado.');
    }

    public function destroy(int $id): void
    {
        AdminMiddleware::handle();
        if (!$this->restaurant->findById($id)) Response::notFound('Restaurante não encontrado.');
        $this->restaurant->delete($id);
        Response::success(null, 'Restaurante removido.');
    }
}