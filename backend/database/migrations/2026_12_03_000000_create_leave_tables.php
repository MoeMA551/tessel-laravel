<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 2: time off.
 * Days used are not stored in leave_balances: they are added up from requests, so they can never drift.
 */
return new class extends Migration
{
    private const HOLIDAYS = [
        // Berlin public holidays, 2026-2028
        '2026-01-01' => "New Year's Day", '2026-03-08' => "International Women's Day",
        '2026-04-03' => 'Good Friday', '2026-04-06' => 'Easter Monday', '2026-05-01' => 'Labour Day',
        '2026-05-14' => 'Ascension Day', '2026-05-25' => 'Whit Monday', '2026-10-03' => 'German Unity Day',
        '2026-12-25' => 'Christmas Day', '2026-12-26' => 'Second Day of Christmas',
        '2027-01-01' => "New Year's Day", '2027-03-08' => "International Women's Day",
        '2027-03-26' => 'Good Friday', '2027-03-29' => 'Easter Monday', '2027-05-01' => 'Labour Day',
        '2027-05-06' => 'Ascension Day', '2027-05-17' => 'Whit Monday', '2027-10-03' => 'German Unity Day',
        '2027-12-25' => 'Christmas Day', '2027-12-26' => 'Second Day of Christmas',
        '2028-01-01' => "New Year's Day", '2028-03-08' => "International Women's Day",
        '2028-04-14' => 'Good Friday', '2028-04-17' => 'Easter Monday', '2028-05-01' => 'Labour Day',
        '2028-05-25' => 'Ascension Day', '2028-06-05' => 'Whit Monday', '2028-10-03' => 'German Unity Day',
        '2028-12-25' => 'Christmas Day', '2028-12-26' => 'Second Day of Christmas',
    ];

    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->date('holiday_date')->primary();
            $table->string('name', 100);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->integer('leave_year');
            $table->integer('days_total');
            $table->timestamps();
            $table->unique(['user_id', 'leave_year']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('type', 20);   // VACATION or UNPAID
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('days');
            $table->string('note', 500)->nullable();
            $table->string('status', 20); // PENDING, APPROVED, DENIED, CANCELLED
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestampTz('decided_at')->nullable();
            $table->string('decision_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'start_date']);
            $table->index('status');
        });

        foreach (self::HOLIDAYS as $date => $name) {
            DB::table('holidays')->insert(['holiday_date' => $date, 'name' => $name]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('holidays');
    }
};
