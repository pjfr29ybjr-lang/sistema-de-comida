<?php
// ============================================================
// File: backend/controllers/AuthController.php
// Purpose: Authentication — login, register, logout, reset password
// ============================================================

class AuthController
{
    private User $user;

    public function __construct()
    {
        $this->user = new User();
    }

    // POST /api/auth/register
    public function register(): void
    {
        $data = Sanitizer::body();

        $v = Validator::make($data)
            ->required('name',     'Nome')
            ->required('email',    'E-mail')
            ->required('password', 'Senha')
            ->email('email', 'E-mail')
            ->minLength('name',     2, 'Nome')
            ->minLength('password', 6, 'Senha')
            ->maxLength('name',   120, 'Nome');

        if ($v->fails()) {
            Response::error($v->firstError(), 422, $v->errors());
        }

        if ($this->user->emailExists(Sanitizer::email($data['email']))) {
            Response::error('Este e-mail já está registado.', 409);
        }

        $id = $this->user->create([
            'name'     => Sanitizer::string($data['name']),
            'email'    => Sanitizer::email($data['email']),
            'password' => $data['password'],
            'phone'    => Sanitizer::string($data['phone']   ?? ''),
            'address'  => Sanitizer::string($data['address'] ?? ''),
        ]);

        $newUser = $this->user->findById($id);
        $token   = Jwt::encode(['sub' => $id, 'role' => 'client', 'name' => $newUser['name']]);

        Response::created(['token' => $token, 'user' => $newUser], 'Conta criada com sucesso.');
    }

    // POST /api/auth/login
    public function login(): void
    {
        $data = Sanitizer::body();

        $v = Validator::make($data)
            ->required('email',    'E-mail')
            ->required('password', 'Senha')
            ->email('email', 'E-mail');

        if ($v->fails()) {
            Response::error($v->firstError(), 422, $v->errors());
        }

        $user = $this->user->findByEmail(Sanitizer::email($data['email']));

        if (!$user || !password_verify($data['password'], $user['password'])) {
            Response::error('E-mail ou senha incorretos.', 401);
        }

        $token = Jwt::encode([
            'sub'  => $user['id'],
            'role' => $user['role'],
            'name' => $user['name'],
        ]);

        unset($user['password'], $user['reset_token'], $user['reset_expires']);

        Response::success(['token' => $token, 'user' => $user], 'Login realizado com sucesso.');
    }

    // POST /api/auth/forgot-password
    public function forgotPassword(): void
    {
        $data  = Sanitizer::body();
        $email = Sanitizer::email($data['email'] ?? '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('E-mail inválido.', 422);
        }

        $user = $this->user->findByEmail($email);

        // Always return success to prevent email enumeration
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $this->user->setResetToken($email, $token);
            // In production: send email with reset link containing $token
        }

        Response::success(null, 'Se o e-mail existir, receberá instruções de recuperação.');
    }

    // POST /api/auth/reset-password
    public function resetPassword(): void
    {
        $data = Sanitizer::body();

        $v = Validator::make($data)
            ->required('token',    'Token')
            ->required('password', 'Nova senha')
            ->minLength('password', 6, 'Nova senha');

        if ($v->fails()) {
            Response::error($v->firstError(), 422, $v->errors());
        }

        $user = $this->user->findByResetToken($data['token']);
        if (!$user) {
            Response::error('Token inválido ou expirado.', 400);
        }

        $this->user->updatePassword($user['id'], $data['password']);
        $this->user->clearResetToken($user['id']);

        Response::success(null, 'Senha alterada com sucesso. Faça login.');
    }

    // GET /api/auth/me  (protected)
    public function me(): void
    {
        $payload = AuthMiddleware::handle();
        $user    = $this->user->findById($payload['sub']);

        if (!$user) {
            Response::notFound('Utilizador não encontrado.');
        }

        Response::success($user);
    }
}