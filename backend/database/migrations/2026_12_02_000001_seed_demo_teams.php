<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Made-up demo data. Every account's password is: demo1234
 * Two teams, so you can show that a manager only sees their own team.
 * It's a migration (not a seeder) so it runs by itself everywhere: your laptop, CI and Render.
 */
return new class extends Migration
{
    private const PEOPLE = [
        // name, email, role, team
        ['Aiko Tanaka', 'aiko.tanaka@example.com', 'MANAGER', 'Front Desk'],
        ['Kenji Sato', 'kenji.sato@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Mia Lopez', 'mia.lopez@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Arjun Mehta', 'arjun.mehta@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Sofia Rossi', 'sofia.rossi@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Lukas Weber', 'lukas.weber@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Hana Kim', 'hana.kim@example.com', 'EMPLOYEE', 'Front Desk'],
        ['Daniel Okafor', 'daniel.okafor@example.com', 'MANAGER', 'Housekeeping'],
        ['Lena Novak', 'lena.novak@example.com', 'EMPLOYEE', 'Housekeeping'],
        ['Tomas Silva', 'tomas.silva@example.com', 'EMPLOYEE', 'Housekeeping'],
    ];

    public function up(): void
    {
        $now = now();
        $teamIds = [];
        foreach (['Front Desk', 'Housekeeping'] as $team) {
            $teamIds[$team] = DB::table('teams')->insertGetId(
                ['name' => $team, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $password = Hash::make('demo1234');
        foreach (self::PEOPLE as [$name, $email, $role, $team]) {
            $id = DB::table('users')->insertGetId([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'team_id' => $teamIds[$team],
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($role === 'MANAGER') {
                DB::table('teams')->where('id', $teamIds[$team])->update(['manager_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        $emails = array_column(self::PEOPLE, 1);
        DB::table('teams')->whereIn('name', ['Front Desk', 'Housekeeping'])->update(['manager_id' => null]);
        DB::table('users')->whereIn('email', $emails)->delete();
        DB::table('teams')->whereIn('name', ['Front Desk', 'Housekeeping'])->delete();
    }
};
