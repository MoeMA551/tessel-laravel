<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Employee side of time off. The routes only let role EMPLOYEE in (routes/spa.php). */
class EmployeeLeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leave)
    {
    }

    /** GET /api/employee/leave: this year's balance and all my requests, newest first. */
    public function index(Request $request): JsonResponse
    {
        $me = $request->user();

        return response()->json([
            'balance' => $this->leave->balance($me->id, $this->leave->today()->year)->toArray(),
            'requests' => $this->leave->myRequests($me->id)->map(fn (LeaveRequest $r) => $r->toApiArray())->values(),
        ]);
    }

    /** GET /api/employee/leave/days?start=2026-12-21&end=2026-12-27: shown live in the request form. */
    public function days(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'days' => $this->leave->countWorkingDays(
                CarbonImmutable::parse($data['start']),
                CarbonImmutable::parse($data['end']),
            ),
        ]);
    }

    /** POST /api/employee/leave-requests with JSON {type, startDate, endDate, note}. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:VACATION,UNPAID'],
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $created = $this->leave->create(
            $request->user(),
            $data['type'],
            CarbonImmutable::parse($data['startDate']),
            CarbonImmutable::parse($data['endDate']),
            $data['note'] ?? null,
        );

        return response()->json($created->toApiArray(), 201);
    }
}
