<?php
/**
 * Order Routes
 */

use App\Controllers\OrderController;
use App\Controllers\ExportController;

$router->group('/orders', function() use ($router) {
    $router->get('/',           [OrderController::class, 'index'],      ['auth']);
    $router->post('/',          [OrderController::class, 'store'],      ['auth']);
    $router->get('/{id}',       [OrderController::class, 'show'],       ['auth']);
    $router->put('/{id}/cancel',[OrderController::class, 'cancel'],     ['auth']);
    $router->get('/{id}/track', [OrderController::class, 'track'],      ['auth']);
});

// Export
$router->group('/export', function() use ($router) {
    $router->get('/orders/csv', [ExportController::class, 'ordersCsv'], ['auth', 'admin']);
    $router->get('/orders/pdf', [ExportController::class, 'ordersPdf'], ['auth', 'admin']);
    $router->get('/foods/csv',  [ExportController::class, 'foodsCsv'],  ['auth', 'admin']);
    $router->get('/users/csv',  [ExportController::class, 'usersCsv'],  ['auth', 'admin']);
});