<?php
/**
 * Food & Category Routes
 */

use App\Controllers\FoodController;
use App\Controllers\CategoryController;
use App\Controllers\FavoriteController;
use App\Controllers\CartController;

// Public food routes
$router->group('/foods', function() use ($router) {
    $router->get('/',           [FoodController::class, 'index']);
    $router->get('/featured',   [FoodController::class, 'featured']);
    $router->get('/search',     [FoodController::class, 'search']);
    $router->get('/{id}',       [FoodController::class, 'show']);
    $router->get('/{id}/related',[FoodController::class,'related']);
});

// Public category routes
$router->group('/categories', function() use ($router) {
    $router->get('/',       [CategoryController::class, 'index']);
    $router->get('/{id}',   [CategoryController::class, 'show']);
    $router->get('/{id}/foods', [CategoryController::class, 'foods']);
});

// Authenticated: Favorites
$router->group('/favorites', function() use ($router) {
    $router->get('/',           [FavoriteController::class, 'index'],   ['auth']);
    $router->post('/',          [FavoriteController::class, 'toggle'],  ['auth']);
    $router->delete('/{foodId}',[FavoriteController::class, 'remove'],  ['auth']);
});

// Authenticated: Cart
$router->group('/cart', function() use ($router) {
    $router->get('/',           [CartController::class, 'index'],       ['auth']);
    $router->post('/items',     [CartController::class, 'addItem'],     ['auth']);
    $router->put('/items/{id}', [CartController::class, 'updateItem'],  ['auth']);
    $router->delete('/items/{id}',[CartController::class,'removeItem'], ['auth']);
    $router->delete('/',        [CartController::class, 'clear'],       ['auth']);
});