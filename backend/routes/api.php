<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Every route here is under /api (set up by `php artisan install:api`).

Route::get('/health', HealthController::class);
