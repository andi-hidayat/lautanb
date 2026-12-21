<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'email',
    'company',
    'additional_companies',
    'role',
    'position',
    'division',
    'additional_divisions',
    'nik',
    'birth_place',
    'birth_date',
    'gender',
    'religion',
    'marital_status',
    'phone',
    'address',
    'photo',
    'employment_status',
    'employment_type',
    'office_location_id',
    'basic_salary',
    'fixed_allowance',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Employee $employee): void {
            $employee->user()
                ->where('email', '!=', $employee->email)
                ->update(['email' => $employee->email]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'additional_companies' => 'array',
            'additional_divisions' => 'array',
            'birth_date' => 'date',
            'basic_salary' => 'decimal:2',
            'fixed_allowance' => 'decimal:2',
        ];
    }

    /**
     * Get the user account linked to the employee.
     *
     * @return HasOne<User, $this>
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * @return HasOne<EmployeeJob, $this>
     */
    public function job(): HasOne
    {
        return $this->hasOne(EmployeeJob::class);
    }

    /**
     * @return HasOne<EmployeeAdministration, $this>
     */
    public function administration(): HasOne
    {
        return $this->hasOne(EmployeeAdministration::class);
    }

    /**
     * @return HasMany<EmployeeDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    /**
     * @return BelongsTo<OfficeLocation, $this>
     */
    public function officeLocation(): BelongsTo
    {
        return $this->belongsTo(OfficeLocation::class);
    }

    /**
     * Get all companies this employee belongs to (primary and additional).
     *
     * @return array<int, string>
     */
    public function allCompanies(): array
    {
        $companies = [];

        if (filled($this->company)) {
            $companies[] = (string) $this->company;
        }

        if (is_array($this->additional_companies)) {
            $companies = array_merge($companies, $this->additional_companies);
        }

        return array_values(array_unique(array_filter($companies)));
    }

    /**
     * Check whether the employee belongs to the given company.
     */
    public function belongsToCompany(?string $company): bool
    {
        if (blank($company)) {
            return true;
        }

        return in_array($company, $this->allCompanies(), true);
    }

    /**
     * Get all divisions this employee belongs to (primary and additional).
     *
     * @return array<int, string>
     */
    public function allDivisions(): array
    {
        $divisions = [];

        if (filled($this->division)) {
            $divisions[] = (string) $this->division;
        }

        if (is_array($this->additional_divisions)) {
            $divisions = array_merge($divisions, $this->additional_divisions);
        }

        return array_values(array_unique(array_filter($divisions)));
    }

    /**
     * Check whether the employee belongs to the given division.
     */
    public function belongsToDivision(?string $division): bool
    {
        if (blank($division)) {
            return true;
        }

        return in_array($division, $this->allDivisions(), true);
    }
}
