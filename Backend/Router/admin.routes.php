<?php
/**
 * Admin Routes
 */

use App\Controllers\AdminController;
use App\Controllers\FoodController;
use App\Controllers\CategoryController;
use App\Controllers\OrderController;
use App\Controllers\UserController;

$router->group('/admin', function() use ($router) {

    // Dashboard
    $router->get('/dashboard',      [AdminController::class, 'dashboard'],       ['auth','admin']);
    $router->get('/stats',          [AdminController::class, 'stats'],           ['auth','admin']);
    $router->get('/revenue',        [AdminController::class, 'revenue'],         ['auth','admin']);

    // Users management
    $router->get('/users',          [UserController::class, 'index'],            ['auth','admin']);
    $router->get('/users/{id}',     [UserController::class, 'show'],             ['auth','admin']);
    $router->put('/users/{id}',     [UserController::class, 'adminUpdate'],      ['auth','admin']);
    $router->delete('/users/{id}',  [UserController::class, 'destroy'],          ['auth','admin']);
    $router->put('/users/{id}/toggle-status',[UserController::class,'toggleStatus'],['auth','admin']);

    // Foods management
    $router->post('/foods',         [FoodController::class, 'store'],            ['auth','admin']);
    $router->put('/foods/{id}',     [FoodController::class, 'update'],           ['auth','admin']);
    $router->delete('/foods/{id}',  [FoodController::class, 'destroy'],          ['auth','admin']);
    $router->post('/foods/{id}/image',[FoodController::class,'uploadImage'],     ['auth','admin']);
    $router->put('/foods/{id}/availability',[FoodController::class,'toggleAvailability'],['auth','admin']);

    // Categories management
    $router->post('/categories',    [CategoryController::class, 'store'],        ['auth','admin']);
    $router->put('/categories/{id}',[CategoryController::class, 'update'],       ['auth','admin']);
    $router->delete('/categories/{id}',[CategoryController::class,'destroy'],    ['auth','admin']);

    // Orders management
    $router->get('/orders',         [OrderController::class, 'adminIndex'],      ['auth','admin']);
    $router->put('/orders/{id}/status',[OrderController::class,'updateStatus'],  ['auth','admin']);
});