<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Employee side. The routes only let role EMPLOYEE in (routes/spa.php). */
class EmployeeController extends Controller
{
    /** GET /api/employee/home */
    public function home(Request $request): JsonResponse
    {
        $user = $request->user();
        $team = $user->team;

        return response()->json([
            'fullName' => $user->name,
            'teamName' => $team?->name ?? '',
            'managerName' => $team?->manager?->name,
        ]);
    }
}
