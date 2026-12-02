<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_only_the_manager_role_is_a_manager(): void
    {
        $this->assertTrue((new User(['role' => User::MANAGER]))->isManager());
        $this->assertFalse((new User(['role' => User::EMPLOYEE]))->isManager());
    }
}
