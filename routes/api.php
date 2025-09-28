<?php

use App\Http\Controllers\BackendController;
use Illuminate\Support\Facades\Route; // Route facade
use Illuminate\Http\Request; // HTTP requests
/*
|--------------------------------------------------------------------------
| API Routes: Formats and Methods
|--------------------------------------------------------------------------
| Routes in Laravel are defined using the Route facade. Common examples:
|
| Route::get('uri', [Controller::class, 'method']);      // GET
| Route::post('uri', [Controller::class, 'method']);     // POST
| Route::put('uri', [Controller::class, 'method']);      // PUT
| Route::patch('uri', [Controller::class, 'method']);    // PATCH
| Route::delete('uri', [Controller::class, 'method']);   // DELETE
| Route::options('uri', [Controller::class, 'method']);  // OPTIONS
|
| You can also use Route::resource for RESTful resource routes.
|
*/

//----------------------------------------------------------------------------------------------------------------------
// GET Requests
//----------------------------------------------------------------------------------------------------------------------

// Example route returning a JSON response
// URL example: http://localhost:port/api/test
Route::get('/test', fn() => "<pre>" . json_encode([
    'status' => 'success',
    'data' => [
        'user' => [
            'id' => 1,
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'roles' => ['admin', 'editor']
        ],
        'settings' => [
            'theme' => 'dark',
            'notifications' => true
        ]
    ],
    'message' => 'API is working!'
], JSON_PRETTY_PRINT) . "</pre>");

// CRUD routes
Route::get('/backend/{id}', [BackendController::class, 'get']);
Route::get('/backend', [BackendController::class, 'getAll']);
Route::post('/backend', [BackendController::class, 'create']);
Route::put('/backend/{id}', [BackendController::class, 'update']);
Route::delete('/backend/{id}', [BackendController::class, 'delete']);
