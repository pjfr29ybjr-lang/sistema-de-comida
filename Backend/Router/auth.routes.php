<?php
/**
 * Auth Routes
 */

use App\Controllers\AuthController;
use App\Controllers\UserController;

$router->group('/auth', function() use ($router) {
    $router->post('/register',      [AuthController::class, 'register']);
    $router->post('/login',         [AuthController::class, 'login']);
    $router->post('/logout',        [AuthController::class, 'logout'],        ['auth']);
    $router->post('/refresh',       [AuthController::class, 'refresh']);
    $router->post('/forgot-password',[AuthController::class, 'forgotPassword']);
    $router->post('/reset-password',[AuthController::class, 'resetPassword']);
    $router->get('/me',             [UserController::class, 'profile'],       ['auth']);
    $router->put('/me',             [UserController::class, 'updateProfile'], ['auth']);
    $router->put('/me/password',    [UserController::class, 'changePassword'],['auth']);
    $router->post('/me/avatar',     [UserController::class, 'uploadAvatar'],  ['auth']);
});