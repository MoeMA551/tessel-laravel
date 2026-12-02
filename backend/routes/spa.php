<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ManagerController;
use Illuminate\Support\Facades\Route;

/*
 * The React app's API. Loaded in bootstrap/app.php under /api with the "web" middleware,
 * so it gets the session cookie (login) and CSRF protection.
 * Who can call what:
 *   anyone      POST /api/auth/login (max 10 tries a minute)
 *   logged in   POST /api/auth/logout, GET /api/auth/me
 *   employees   /api/employee/...
 *   managers    /api/manager/...
 */

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::middleware('role:EMPLOYEE')->prefix('employee')->group(function () {
        Route::get('/home', [EmployeeController::class, 'home']);
    });

    Route::middleware('role:MANAGER')->prefix('manager')->group(function () {
        Route::get('/team', [ManagerController::class, 'team']);
    });
});
