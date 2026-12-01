<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * GET /api/health
 *
 * Proves the whole chain works: browser -> React -> API -> database.
 * Returns 200 when the database answers, 503 when it doesn't.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $databaseUp = $this->databaseIsUp();

        return response()->json([
            'status' => $databaseUp ? 'ok' : 'degraded',
            'database' => $databaseUp ? 'up' : 'down',
            'time' => now()->toIso8601ZuluString(),
        ], $databaseUp ? 200 : 503);
    }

    private function databaseIsUp(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
