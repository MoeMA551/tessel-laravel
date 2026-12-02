<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1: teams, and each user's role and team.
 * (Laravel's own first migration already created the users table: id, name, email, password...)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('EMPLOYEE'); // EMPLOYEE or MANAGER
            $table->foreignId('team_id')->nullable()->index()->constrained('teams');
            $table->boolean('active')->default(true);
        });

        Schema::table('audit_log', function (Blueprint $table) {
            $table->foreign('actor_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
            $table->dropColumn(['role', 'active']);
        });

        Schema::dropIfExists('teams');
    }
};
