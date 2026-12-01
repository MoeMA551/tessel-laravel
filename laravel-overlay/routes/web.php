<?php

use Illuminate\Support\Facades\Route;

/*
 * Every page that is not under /api is the React app.
 * The Docker build copies React's index.html to public/spa.html,
 * and React Router decides what to show for /login, /manager...
 * (During development React runs on its own server, port 5173, so this isn't used.)
 */
Route::get('/{path?}', function () {
    $spa = public_path('spa.html');
    abort_unless(file_exists($spa), 404, 'The React app is not built. Run it with Docker, or use npm run dev.');

    return response()->file($spa);
})->where('path', '^(?!api).*$');
