<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'department',
    'division',
    'position',
    'grade',
    'employment_status',
    'join_date',
    'contract_start',
    'contract_end',
    'supervisor',
    'work_location',
    'shift',
    'notes',
])]
class EmployeeJob extends Model
{
    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
