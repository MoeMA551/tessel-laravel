<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    public const VACATION = 'VACATION';

    public const UNPAID = 'UNPAID';

    public const PENDING = 'PENDING';

    public const APPROVED = 'APPROVED';

    public const DENIED = 'DENIED';

    protected $fillable = [
        'user_id', 'type', 'start_date', 'end_date', 'days', 'note',
        'status', 'decided_by', 'decided_at', 'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'decided_at' => 'immutable_datetime',
            'days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Only vacation days come out of the yearly allowance. */
    public function usesBalance(): bool
    {
        return $this->type === self::VACATION;
    }

    /** The JSON shape the React app expects (same as the Java version). */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'startDate' => $this->start_date->toDateString(),
            'endDate' => $this->end_date->toDateString(),
            'days' => $this->days,
            'note' => $this->note,
            'status' => $this->status,
            'decisionReason' => $this->decision_reason,
            'decidedAt' => $this->decided_at?->toIso8601ZuluString(),
        ];
    }
}
