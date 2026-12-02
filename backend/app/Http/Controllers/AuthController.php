<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Session login for the React app (same site): Laravel keeps the login in an
 * HttpOnly session cookie, and checks the XSRF-TOKEN / X-XSRF-TOKEN pair on every POST.
 */
class AuthController extends Controller
{
    /** POST /api/auth/login with form fields "username" (the email) and "password". */
    public function login(Request $request): JsonResponse
    {
        $credentials = [
            'email' => Str::lower(trim((string) $request->input('username'))),
            'password' => (string) $request->input('password'),
            'active' => true, // switched-off accounts can't log in
        ];

        if (! Auth::attempt($credentials)) {
            return response()->json(['error' => 'Wrong email or password'], 401);
        }

        // New session id after login, so an old one can't be reused (session fixation)
        $request->session()->regenerate();

        return response()->json($request->user()->toMeArray());
    }

    /** POST /api/auth/logout */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** GET /api/auth/me: 200 with the user, or 401 if nobody is logged in. */
    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->toMeArray());
    }
}
