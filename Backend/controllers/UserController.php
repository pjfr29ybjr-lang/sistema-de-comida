<?php
// ============================================================
// File: backend/controllers/UserController.php
// Purpose: User profile — view, update, change password
// ============================================================

class UserController
{
    private User $user;

    public function __construct()
    {
        $this->user = new User();
    }

    // GET /api/users/profile
    public function profile(): void
    {
        $payload = AuthMiddleware::handle();
        $user    = $this->user->findById($payload['sub']);
        if (!$user) Response::notFound('Utilizador não encontrado.');
        Response::success($user);
    }

    // PUT /api/users/profile
    public function updateProfile(): void
    {
        $payload = AuthMiddleware::handle();
        $data    = Sanitizer::body();

        $v = Validator::make($data)
            ->required('name', 'Nome')
            ->minLength('name', 2, 'Nome');

        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $this->user->update($payload['sub'], [
            'name'    => Sanitizer::string($data['name']),
            'phone'   => Sanitizer::string($data['phone']   ?? ''),
            'address' => Sanitizer::string($data['address'] ?? ''),
        ]);

        Response::success($this->user->findById($payload['sub']), 'Perfil atualizado.');
    }

    // POST /api/users/change-password
    public function changePassword(): void
    {
        $payload = AuthMiddleware::handle();
        $data    = Sanitizer::body();

        $v = Validator::make($data)
            ->required('current_password', 'Senha atual')
            ->required('new_password',     'Nova senha')
            ->minLength('new_password', 6, 'Nova senha');

        if ($v->fails()) Response::error($v->firstError(), 422, $v->errors());

        $userFull = $this->user->findByEmail(
            $this->user->findById($payload['sub'])['email']
        );

        if (!password_verify($data['current_password'], $userFull['password'])) {
            Response::error('Senha atual incorreta.', 401);
        }

        $this->user->updatePassword($payload['sub'], $data['new_password']);
        Response::success(null, 'Senha alterada com sucesso.');
    }

    // GET /api/users  [admin]
    public function index(): void
    {
        AdminMiddleware::handle();
        $page  = Sanitizer::int($_GET['page'] ?? 1);
        $users = $this->user->all($page);
        $total = $this->user->countAll();
        Response::success(['items' => $users, 'total' => $total]);
    }

    // PATCH /api/users/:id/toggle  [admin]
    public function toggleActive(int $id): void
    {
        AdminMiddleware::handle();
        if (!$this->user->findById($id)) Response::notFound('Utilizador não encontrado.');
        $this->user->toggleActive($id);
        Response::success(null, 'Status do utilizador alterado.');
    }
}