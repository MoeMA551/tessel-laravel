<?php

namespace Tests\Feature;

use App\Models\LeaveBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The whole time-off flow against the database, with "today" fixed to Tuesday 1 December 2026.
 * Monday 14 December 2026 has no public holidays that week.
 */
class LeaveTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(10, 0));
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function kenji(): User
    {
        return $this->user('kenji.sato@example.com');
    }

    private function aiko(): User
    {
        return $this->user('aiko.tanaka@example.com');
    }

    private function ask(string $type, string $start, string $end, ?string $note = null)
    {
        return $this->actingAs($this->kenji())->postJson('/api/employee/leave-requests', [
            'type' => $type, 'startDate' => $start, 'endDate' => $end, 'note' => $note,
        ]);
    }

    public function test_employee_asks_and_their_manager_approves(): void
    {
        $id = $this->ask('VACATION', self::MONDAY, '2026-12-16', '  Family visit  ')
            ->assertCreated()
            ->assertJson(['status' => 'PENDING', 'days' => 3, 'note' => 'Family visit'])
            ->json('id');

        $this->actingAs($this->aiko())->getJson('/api/manager/leave-requests')
            ->assertOk()
            ->assertJsonFragment(['id' => $id, 'employeeName' => 'Kenji Sato', 'availableDays' => 22]);

        $this->actingAs($this->aiko())->postJson("/api/manager/leave-requests/{$id}/approve")
            ->assertOk()
            ->assertJson(['status' => 'APPROVED']);

        $this->actingAs($this->kenji())->getJson('/api/employee/leave')
            ->assertOk()
            ->assertJsonPath('requests.0.status', 'APPROVED')
            ->assertJsonPath('balance.booked', 3)
            ->assertJsonPath('balance.pending', 0)
            ->assertJsonPath('balance.available', 22);

        // both steps are in the audit log
        $this->assertSame(2, DB::table('audit_log')
            ->where('target_type', 'leave_request')->where('target_id', $id)->count());
    }

    public function test_waiting_days_count_against_the_balance(): void
    {
        $this->ask('VACATION', self::MONDAY, '2026-12-15')->assertCreated();

        $this->actingAs($this->kenji())->getJson('/api/employee/leave')
            ->assertJsonPath('balance.total', 25)
            ->assertJsonPath('balance.pending', 2)
            ->assertJsonPath('balance.available', 23);
    }

    public function test_another_teams_manager_cannot_see_or_decide(): void
    {
        $id = $this->ask('VACATION', self::MONDAY, self::MONDAY)->json('id');
        $daniel = $this->user('daniel.okafor@example.com');

        $this->actingAs($daniel)->postJson("/api/manager/leave-requests/{$id}/approve")->assertNotFound();
        $this->actingAs($daniel)->getJson('/api/manager/leave-requests')->assertOk()->assertJsonMissing(['id' => $id]);
    }

    public function test_denying_needs_a_reason(): void
    {
        $id = $this->ask('UNPAID', self::MONDAY, self::MONDAY)->json('id');

        $this->actingAs($this->aiko())->postJson("/api/manager/leave-requests/{$id}/deny")
            ->assertStatus(400)
            ->assertJson(['error' => 'Give a reason when you deny a request']);

        $this->actingAs($this->aiko())->postJson("/api/manager/leave-requests/{$id}/deny", ['reason' => 'Short-staffed that week'])
            ->assertOk()
            ->assertJson(['status' => 'DENIED', 'decisionReason' => 'Short-staffed that week']);
    }

    public function test_a_request_cannot_be_decided_twice(): void
    {
        $id = $this->ask('VACATION', self::MONDAY, self::MONDAY)->json('id');
        $this->actingAs($this->aiko())->postJson("/api/manager/leave-requests/{$id}/approve")->assertOk();

        $this->actingAs($this->aiko())->postJson("/api/manager/leave-requests/{$id}/deny", ['reason' => 'Changed my mind'])
            ->assertStatus(409)
            ->assertJson(['error' => 'This request was already approved']);
    }

    public function test_employee_cannot_decide(): void
    {
        $id = $this->ask('VACATION', self::MONDAY, self::MONDAY)->json('id');

        $this->actingAs($this->kenji())->postJson("/api/manager/leave-requests/{$id}/approve")->assertForbidden();
    }

    public function test_rules_give_clear_messages(): void
    {
        $this->ask('VACATION', '2026-11-30', '2026-11-30')
            ->assertStatus(400)->assertJson(['error' => "Time off can't start in the past"]);

        $this->ask('VACATION', '2026-12-12', '2026-12-13') // Saturday and Sunday
            ->assertStatus(400)->assertJson(['error' => 'Those dates are all weekends or public holidays']);

        $this->ask('VACATION', '2026-12-28', '2027-01-04')
            ->assertStatus(400)->assertJson(['error' => 'Split time off over New Year into two requests, one per year']);

        $this->actingAs($this->kenji())->postJson('/api/employee/leave-requests', ['startDate' => self::MONDAY, 'endDate' => self::MONDAY])
            ->assertStatus(400)->assertJson(['error' => 'The type field is required.']);
    }

    public function test_overlapping_requests_are_refused(): void
    {
        $this->ask('VACATION', self::MONDAY, '2026-12-16')->assertCreated();

        $this->ask('UNPAID', '2026-12-16', '2026-12-17')
            ->assertStatus(400)->assertJson(['error' => 'You already have time off on some of these days']);
    }

    public function test_not_enough_vacation_days_but_unpaid_is_fine(): void
    {
        LeaveBalance::create(['user_id' => $this->kenji()->id, 'leave_year' => 2026, 'days_total' => 2]);

        $this->ask('VACATION', self::MONDAY, '2026-12-16')
            ->assertStatus(400)->assertJson(['error' => 'Not enough vacation days: this needs 3 and you have 2 left']);

        $this->ask('UNPAID', self::MONDAY, '2026-12-16')->assertCreated()->assertJson(['days' => 3]);
    }

    public function test_days_preview_skips_weekends_and_holidays(): void
    {
        // Mon 21 to Sun 27 Dec 2026: 5 weekdays, minus Christmas Day (Fri 25) = 4
        $this->actingAs($this->kenji())->getJson('/api/employee/leave/days?start=2026-12-21&end=2026-12-27')
            ->assertOk()
            ->assertJson(['days' => 4]);
    }
}
