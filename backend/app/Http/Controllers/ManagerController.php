<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Manager side. The routes only let role MANAGER in (routes/spa.php). */
class ManagerController extends Controller
{
    /** GET /api/manager/team: the manager's own team only. The team comes from the session, never the request. */
    public function team(Request $request): JsonResponse
    {
        $manager = $request->user();

        $members = User::query()
            ->where('team_id', $manager->team_id)
            ->where('role', User::EMPLOYEE)
            ->where('active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (User $member) => [
                'id' => $member->id,
                'fullName' => $member->name,
                'email' => $member->email,
            ])
            ->values();

        return response()->json([
            'teamName' => $manager->team?->name ?? '',
            'members' => $members,
        ]);
    }
}
