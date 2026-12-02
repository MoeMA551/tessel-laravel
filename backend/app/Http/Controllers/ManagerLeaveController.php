<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Manager side of time off. The routes only let role MANAGER in (routes/spa.php). Own team only. */
class ManagerLeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leave)
    {
    }

    /** GET /api/manager/leave-requests?status=pending (default) or ?status=decided */
    public function index(Request $request): JsonResponse
    {
        $teamId = (int) $request->user()->team_id;
        $pending = strtolower((string) $request->query('status', 'pending')) !== 'decided';
        $found = $pending ? $this->leave->pendingForTeam($teamId) : $this->leave->decidedForTeam($teamId);

        $names = User::whereIn('id', $found->pluck('user_id')->unique())->pluck('name', 'id');

        return response()->json($found->map(fn (LeaveRequest $r) => $r->toApiArray() + [
            'employeeId' => $r->user_id,
            'employeeName' => $names[$r->user_id] ?? 'Unknown',
            'availableDays' => $this->availableIfRelevant($r),
        ])->values());
    }

    /** POST /api/manager/leave-requests/{id}/approve with an optional {reason}. */
    public function approve(Request $request, int $id): JsonResponse
    {
        return $this->decide($request, $id, true);
    }

    /** POST /api/manager/leave-requests/{id}/deny with {reason} (required). */
    public function deny(Request $request, int $id): JsonResponse
    {
        return $this->decide($request, $id, false);
    }

    private function decide(Request $request, int $id, bool $approve): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $decided = $this->leave->decide($request->user(), $id, $approve, $data['reason'] ?? null);

        return response()->json($decided->toApiArray());
    }

    /** For a waiting vacation request, show the manager how many days the person has left. */
    private function availableIfRelevant(LeaveRequest $r): ?int
    {
        if (! $r->isPending() || ! $r->usesBalance()) {
            return null;
        }

        return $this->leave->balance($r->user_id, $r->start_date->year)->available();
    }
}
