<?php
// ============================================================
// File: backend/controllers/CategoryController.php
// Purpose: Category listing (public) and CRUD (admin)
// ============================================================

class CategoryController
{
    private Category $category;

    public function __construct()
    {
        $this->category = new Category();
    }

    // GET /api/categories
    public function index(): void
    {
        Response::success($this->category->all());
    }

    // GET /api/categories/:id
    public function show(int $id): void
    {
        $cat = $this->category->findById($id);
        if (!$cat) Response::notFound('Categoria não encontrada.');
        Response::success($cat);
    }

    // POST /api/categories  [admin]
    public function store(): void
    {
        AdminMiddleware::handle();
        $data = Sanitizer::body();

        $v = Validator::make($data)->required('name', 'Nome');
        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $id = $this->category->create([
            'name'        => Sanitizer::string($data['name']),
            'icon'        => Sanitizer::string($data['icon']        ?? ''),
            'description' => Sanitizer::string($data['description'] ?? ''),
        ]);

        Response::created($this->category->findById($id), 'Categoria criada.');
    }

    // PUT /api/categories/:id  [admin]
    public function update(int $id): void
    {
        AdminMiddleware::handle();
        $data = Sanitizer::body();

        if (!$this->category->findById($id)) Response::notFound('Categoria não encontrada.');

        $this->category->update($id, [
            'name'        => Sanitizer::string($data['name']        ?? ''),
            'icon'        => Sanitizer::string($data['icon']        ?? ''),
            'description' => Sanitizer::string($data['description'] ?? ''),
        ]);

        Response::success($this->category->findById($id), 'Categoria atualizada.');
    }

    // DELETE /api/categories/:id  [admin]
    public function destroy(int $id): void
    {
        AdminMiddleware::handle();
        if (!$this->category->findById($id)) Response::notFound('Categoria não encontrada.');
        $this->category->delete($id);
        Response::success(null, 'Categoria removida.');
    }
}