<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Login and logout against the demo data (created by the seed migration). */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function logIn(string $email, string $password = 'demo1234')
    {
        return $this->post('/api/auth/login', ['username' => $email, 'password' => $password]);
    }

    public function test_manager_logs_in_and_gets_their_profile(): void
    {
        $this->logIn('aiko.tanaka@example.com')
            ->assertOk()
            ->assertJson(['fullName' => 'Aiko Tanaka', 'role' => 'MANAGER', 'teamName' => 'Front Desk']);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJson(['email' => 'aiko.tanaka@example.com']);
    }

    public function test_email_is_not_case_sensitive(): void
    {
        $this->logIn('Aiko.Tanaka@Example.com')->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->logIn('aiko.tanaka@example.com', 'wrong')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Wrong email or password']);
    }

    public function test_switched_off_account_cannot_log_in(): void
    {
        User::where('email', 'kenji.sato@example.com')->update(['active' => false]);

        $this->logIn('kenji.sato@example.com')->assertUnauthorized();
    }

    public function test_nobody_logged_in_gets_401(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/manager/team')->assertUnauthorized();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->logIn('kenji.sato@example.com')->assertOk();

        $this->post('/api/auth/logout')->assertNoContent();

        $this->getJson('/api/auth/me')->assertUnauthorized();
    }
}
