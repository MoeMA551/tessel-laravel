<?php

namespace App\Support;

/**
 * Vacation days for one year.
 * taken = approved and already over; booked = approved and still ahead;
 * pending = waiting for the manager; available = what can still be requested.
 */
final class BalanceSummary
{
    public function __construct(
        public readonly int $year,
        public readonly int $total,
        public readonly int $taken,
        public readonly int $booked,
        public readonly int $pending,
    ) {
    }

    public function available(): int
    {
        return $this->total - $this->taken - $this->booked - $this->pending;
    }

    public function toArray(): array
    {
        return [
            'year' => $this->year,
            'total' => $this->total,
            'taken' => $this->taken,
            'booked' => $this->booked,
            'pending' => $this->pending,
            'available' => $this->available(),
        ];
    }
}
