<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\AuditLog;
use App\Support\BalanceSummary;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** All the time-off rules live here, so controllers stay thin and the rules are easy to test. */
class LeaveService
{
    /** Requests that hold days: waiting or approved. */
    private const ACTIVE = [LeaveRequest::PENDING, LeaveRequest::APPROVED];

    private const MAX_RANGE_DAYS = 366;

    /** "Today", via Laravel's now() so tests can fix the date with travelTo(). */
    public function today(): CarbonImmutable
    {
        return now()->toImmutable()->startOfDay();
    }

    /** Monday to Friday between the dates, minus public holidays. */
    public function countWorkingDays(CarbonImmutable $start, CarbonImmutable $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }
        if ($start->addDays(self::MAX_RANGE_DAYS)->lt($end)) {
            throw ApiException::badRequest('Choose a range of one year or less');
        }
        $holidays = DB::table('holidays')
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => substr((string) $date, 0, 10))
            ->all();

        return WorkingDays::count($start, $end, $holidays);
    }

    /** Vacation days for one person and year. Creates the yearly allowance the first time it's needed. */
    public function balance(int $userId, int $year): BalanceSummary
    {
        $total = LeaveBalance::firstOrCreate(
            ['user_id' => $userId, 'leave_year' => $year],
            ['days_total' => config('tessel.leave_default_days', 25)],
        )->days_total;

        $holding = LeaveRequest::query()
            ->where('user_id', $userId)
            ->where('type', LeaveRequest::VACATION)
            ->whereIn('status', self::ACTIVE)
            ->whereBetween('start_date', ["{$year}-01-01", "{$year}-12-31"])
            ->get();

        $today = $this->today();
        $taken = $booked = $pending = 0;
        foreach ($holding as $request) {
            if ($request->isPending()) {
                $pending += $request->days;
            } elseif ($request->end_date->lt($today)) {
                $taken += $request->days;
            } else {
                $booked += $request->days;
            }
        }

        return new BalanceSummary($year, $total, $taken, $booked, $pending);
    }

    public function myRequests(int $userId): Collection
    {
        return LeaveRequest::where('user_id', $userId)->orderByDesc('start_date')->get();
    }

    /** An employee asks for time off. */
    public function create(User $employee, string $type, CarbonImmutable $start, CarbonImmutable $end, ?string $note): LeaveRequest
    {
        if ($end->lt($start)) {
            throw ApiException::badRequest('The end date is before the start date');
        }
        if ($start->lt($this->today())) {
            throw ApiException::badRequest("Time off can't start in the past");
        }
        if ($start->year !== $end->year) {
            throw ApiException::badRequest('Split time off over New Year into two requests, one per year');
        }
        $days = $this->countWorkingDays($start, $end);
        if ($days === 0) {
            throw ApiException::badRequest('Those dates are all weekends or public holidays');
        }

        return DB::transaction(function () use ($employee, $type, $start, $end, $note, $days) {
            $overlapping = LeaveRequest::query()
                ->where('user_id', $employee->id)
                ->whereIn('status', self::ACTIVE)
                ->where('start_date', '<=', $end->toDateString())
                ->where('end_date', '>=', $start->toDateString())
                ->exists();
            if ($overlapping) {
                throw ApiException::badRequest('You already have time off on some of these days');
            }
            if ($type === LeaveRequest::VACATION) {
                $available = $this->balance($employee->id, $start->year)->available();
                if ($days > $available) {
                    throw ApiException::badRequest(
                        "Not enough vacation days: this needs {$days} and you have {$available} left"
                    );
                }
            }

            $request = LeaveRequest::create([
                'user_id' => $employee->id,
                'type' => $type,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'note' => self::clean($note),
                'status' => LeaveRequest::PENDING,
            ]);
            AuditLog::record($employee->id, 'LEAVE_REQUESTED', 'leave_request', $request->id,
                ['type' => $type, 'days' => $days]);

            return $request;
        });
    }

    /** A manager approves or denies a waiting request from their own team. */
    public function decide(User $manager, int $requestId, bool $approve, ?string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($manager, $requestId, $approve, $reason) {
            // lockForUpdate: if two people decide at the same moment, the second waits and then sees it's decided
            $request = LeaveRequest::whereKey($requestId)->lockForUpdate()->first();
            $employee = $request ? User::find($request->user_id) : null;

            // Another team's request: answer as if it doesn't exist, so nothing leaks
            if (! $request || ! $employee || (int) $employee->team_id !== (int) $manager->team_id) {
                throw ApiException::notFound('Request not found');
            }
            if (! $request->isPending()) {
                throw ApiException::conflict('This request was already '.strtolower($request->status));
            }
            $cleanReason = self::clean($reason);
            if (! $approve && $cleanReason === null) {
                throw ApiException::badRequest('Give a reason when you deny a request');
            }

            $request->update([
                'status' => $approve ? LeaveRequest::APPROVED : LeaveRequest::DENIED,
                'decided_by' => $manager->id,
                'decided_at' => now(),
                'decision_reason' => $cleanReason,
            ]);

            $details = ['employeeId' => $employee->id, 'days' => $request->days];
            if ($cleanReason !== null) {
                $details['reason'] = $cleanReason;
            }
            AuditLog::record($manager->id, $approve ? 'LEAVE_APPROVED' : 'LEAVE_DENIED', 'leave_request',
                $request->id, $details);

            return $request;
        });
    }

    public function pendingForTeam(int $teamId): Collection
    {
        return $this->teamQuery($teamId)
            ->where('leave_requests.status', LeaveRequest::PENDING)
            ->orderBy('leave_requests.start_date')
            ->get();
    }

    public function decidedForTeam(int $teamId): Collection
    {
        return $this->teamQuery($teamId)
            ->whereIn('leave_requests.status', [LeaveRequest::APPROVED, LeaveRequest::DENIED])
            ->orderByDesc('leave_requests.decided_at')
            ->get();
    }

    private function teamQuery(int $teamId)
    {
        return LeaveRequest::query()
            ->select('leave_requests.*')
            ->join('users', 'users.id', '=', 'leave_requests.user_id')
            ->where('users.team_id', $teamId);
    }

    private static function clean(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        return trim($text);
    }
}
