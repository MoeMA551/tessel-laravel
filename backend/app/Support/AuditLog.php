<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Writes one row to audit_log for every change: who did what, to which record.
 * Call it inside the same DB::transaction as the change, so both are saved together or not at all.
 */
class AuditLog
{
    public static function record(?int $actorId, string $action, string $targetType, ?int $targetId, array $details = []): void
    {
        DB::table('audit_log')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => json_encode($details),
            'created_at' => now(),
        ]);
    }
}
