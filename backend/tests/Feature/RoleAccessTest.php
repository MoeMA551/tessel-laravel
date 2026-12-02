<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Who can call which endpoint, and what each role sees. */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_employee_cannot_open_manager_endpoints(): void
    {
        $this->actingAs($this->user('kenji.sato@example.com'))
            ->getJson('/api/manager/team')
            ->assertForbidden();
    }

    public function test_manager_cannot_open_employee_endpoints(): void
    {
        $this->actingAs($this->user('aiko.tanaka@example.com'))
            ->getJson('/api/employee/home')
            ->assertForbidden();
    }

    public function test_manager_sees_only_their_own_team(): void
    {
        $this->actingAs($this->user('aiko.tanaka@example.com'))
            ->getJson('/api/manager/team')
            ->assertOk()
            ->assertJsonPath('teamName', 'Front Desk')
            ->assertJsonCount(6, 'members')
            ->assertJsonPath('members.0.fullName', 'Arjun Mehta') // sorted by name
            ->assertJsonMissing(['fullName' => 'Lena Novak']); // Lena is in Housekeeping
    }

    public function test_employee_home_shows_their_manager(): void
    {
        $this->actingAs($this->user('kenji.sato@example.com'))
            ->getJson('/api/employee/home')
            ->assertOk()
            ->assertJson([
                'fullName' => 'Kenji Sato',
                'teamName' => 'Front Desk',
                'managerName' => 'Aiko Tanaka',
            ]);
    }
}
