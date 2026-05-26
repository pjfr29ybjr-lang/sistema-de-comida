<?php
// ============================================================
// File: backend/controllers/FavoriteController.php
// Purpose: Favorites — list and toggle
// ============================================================

class FavoriteController
{
    private Favorite $favorite;

    public function __construct()
    {
        $this->favorite = new Favorite();
    }

    // GET /api/favorites
    public function index(): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        Response::success($this->favorite->getByUser($userId));
    }

    // POST /api/favorites/:food_id  (toggle)
    public function toggle(int $foodId): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        $result = $this->favorite->toggle($userId, $foodId);
        Response::success($result, $result['action'] === 'added' ? 'Adicionado aos favoritos.' : 'Removido dos favoritos.');
    }

    // GET /api/favorites/ids  (returns list of food_ids for current user)
    public function ids(): void
    {
        $userId = AuthMiddleware::handle()['sub'];
        Response::success($this->favorite->getUserFoodIds($userId));
    }
}