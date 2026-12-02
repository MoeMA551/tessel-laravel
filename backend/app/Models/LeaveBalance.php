<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A person's vacation allowance for one year. */
class LeaveBalance extends Model
{
    protected $fillable = ['user_id', 'leave_year', 'days_total'];

    protected function casts(): array
    {
        return ['leave_year' => 'integer', 'days_total' => 'integer'];
    }
}
