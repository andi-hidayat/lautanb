<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email', 'name', 'carried_over_leave', 'remaining_current_leave', 'join_date'])]
class LeaveBalance extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'join_date' => 'date',
        ];
    }

    protected function isEligibleProrate(): Attribute
    {
        return Attribute::get(fn (): bool => ($this->join_date?->diffInMonths(now()) ?? 0) >= 3);
    }

    protected function availableProratedCurrentLeave(): Attribute
    {
        return Attribute::get(function (): int {
            if (! $this->is_eligible_prorate) {
                return 0;
            }

            $used = 12 - $this->remaining_current_leave;

            return max(0, min($this->join_date->diffInMonths(now()), 12) - $used);
        });
    }
}
