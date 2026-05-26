<?php
// ============================================================
// File: backend/controllers/FoodController.php
// Purpose: Food listing (public) and CRUD (admin)
// ============================================================

class FoodController
{
    private Food     $food;
    private Category $category;

    public function __construct()
    {
        $this->food     = new Food();
        $this->category = new Category();
    }

    // GET /api/foods
    public function index(): void
    {
        $filters = [
            'category_id'  => Sanitizer::int($_GET['category_id']  ?? 0) ?: null,
            'restaurant_id'=> Sanitizer::int($_GET['restaurant_id'] ?? 0) ?: null,
            'search'       => Sanitizer::string($_GET['search']     ?? ''),
            'is_available' => 1,
            'is_featured'  => isset($_GET['featured']) ? 1 : null,
            'order_by'     => $_GET['order_by']  ?? 'created_at',
            'direction'    => $_GET['direction']  ?? 'desc',
            'page'         => Sanitizer::int($_GET['page']  ?? 1),
            'limit'        => Sanitizer::int($_GET['limit'] ?? 12),
        ];

        // Remove null filters
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $items = $this->food->all($filters);
        $total = $this->food->countAll($filters);

        Response::success([
            'items'      => $items,
            'total'      => $total,
            'page'       => (int)($_GET['page']  ?? 1),
            'per_page'   => (int)($_GET['limit'] ?? 12),
            'last_page'  => (int)ceil($total / (int)($_GET['limit'] ?? 12)),
        ]);
    }

    // GET /api/foods/:id
    public function show(int $id): void
    {
        $food = $this->food->findById($id);
        if (!$food) Response::notFound('Produto não encontrado.');
        Response::success($food);
    }

    // POST /api/foods  [admin]
    public function store(): void
    {
        AdminMiddleware::handle();

        $data = Sanitizer::body();

        $v = Validator::make($data)
            ->required('name',          'Nome')
            ->required('price',         'Preço')
            ->required('category_id',   'Categoria')
            ->required('restaurant_id', 'Restaurante')
            ->numeric('price',         'Preço')
            ->min('price', 0.01,       'Preço');

        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $id = $this->food->create([
            'category_id'   => Sanitizer::int($data['category_id']),
            'restaurant_id' => Sanitizer::int($data['restaurant_id']),
            'name'          => Sanitizer::string($data['name']),
            'description'   => Sanitizer::string($data['description'] ?? ''),
            'price'         => Sanitizer::float($data['price']),
            'image'         => Sanitizer::string($data['image']        ?? ''),
            'is_available'  => isset($data['is_available'])  ? (int)$data['is_available']  : 1,
            'is_featured'   => isset($data['is_featured'])   ? (int)$data['is_featured']   : 0,
        ]);

        Response::created($this->food->findById($id), 'Produto criado com sucesso.');
    }

    // PUT /api/foods/:id  [admin]
    public function update(int $id): void
    {
        AdminMiddleware::handle();

        $food = $this->food->findById($id);
        if (!$food) Response::notFound('Produto não encontrado.');

        $data = Sanitizer::body();

        $clean = [];
        if (isset($data['name']))          $clean['name']          = Sanitizer::string($data['name']);
        if (isset($data['description']))   $clean['description']   = Sanitizer::string($data['description']);
        if (isset($data['price']))         $clean['price']         = Sanitizer::float($data['price']);
        if (isset($data['category_id']))   $clean['category_id']   = Sanitizer::int($data['category_id']);
        if (isset($data['restaurant_id'])) $clean['restaurant_id'] = Sanitizer::int($data['restaurant_id']);
        if (isset($data['image']))         $clean['image']         = Sanitizer::string($data['image']);
        if (isset($data['is_available']))  $clean['is_available']  = (int)$data['is_available'];
        if (isset($data['is_featured']))   $clean['is_featured']   = (int)$data['is_featured'];

        $this->food->update($id, $clean);
        Response::success($this->food->findById($id), 'Produto atualizado.');
    }

    // DELETE /api/foods/:id  [admin]
    public function destroy(int $id): void
    {
        AdminMiddleware::handle();

        if (!$this->food->findById($id)) Response::notFound('Produto não encontrado.');
        $this->food->delete($id);
        Response::success(null, 'Produto removido.');
    }

    // GET /api/foods/featured
    public function featured(): void
    {
        Response::success($this->food->featured(8));
    }
}