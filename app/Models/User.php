<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'employee_id',
    'email',
    'password',
    'signature_path',
    'can_create_pr_lbi',
    'can_create_pr_lba',
    'can_sign_pr_lbi',
    'can_sign_pr_lba',
    'can_use_per_item_payment_accounts',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const array PURCHASE_REQUEST_PERMISSION_FIELDS = [
        'can_create_pr_lbi',
        'can_create_pr_lba',
        'can_sign_pr_lbi',
        'can_sign_pr_lba',
        'can_use_per_item_payment_accounts',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        static::deleted(function (User $user): void {
            if (filled($user->signature_path)) {
                Storage::disk('local')->delete($user->signature_path);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'can_create_pr_lbi' => 'boolean',
            'can_create_pr_lba' => 'boolean',
            'can_sign_pr_lbi' => 'boolean',
            'can_sign_pr_lba' => 'boolean',
            'can_use_per_item_payment_accounts' => 'boolean',
        ];
    }

    /**
     * Get the employee that owns the user account.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the tickets submitted by the user.
     *
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    /**
     * Get the tickets assigned to the user.
     *
     * @return HasMany<Ticket, $this>
     */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    /**
     * Get the salary slips belonging to the user.
     *
     * @return HasMany<SalarySlip, $this>
     */
    public function salarySlips(): HasMany
    {
        return $this->hasMany(SalarySlip::class);
    }

    /**
     * Get the payroll records belonging to the user.
     *
     * @return HasMany<Payroll, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Get the messages written by the user.
     *
     * @return HasMany<TicketMessage, $this>
     */
    public function ticketMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    /**
     * Determine whether the user belongs to the IT division.
     */
    public function isItStaff(): bool
    {
        return $this->division === 'it';
    }

    /**
     * Determine whether the user can handle tickets (IT division, admin, or superadmin).
     */
    public function canHandleTickets(): bool
    {
        return $this->isStaff() || $this->isItStaff();
    }

    /**
     * Determine whether the user can create purchase requests for a company.
     */
    public function canCreatePurchaseRequestsFor(string $company): bool
    {
        return in_array($company, ['lbi', 'lba'], true)
            && (bool) $this->getAttribute('can_create_pr_'.$company);
    }

    /**
     * Determine whether the user can sign purchase requests for a company.
     */
    public function canSignPurchaseRequestsFor(string $company): bool
    {
        return in_array($company, ['lbi', 'lba'], true)
            && (bool) $this->getAttribute('can_sign_pr_'.$company);
    }

    /**
     * Determine whether the user can assign a separate payment account to each request item.
     */
    public function canUsePerItemPaymentAccounts(): bool
    {
        return (bool) $this->can_use_per_item_payment_accounts;
    }

    /**
     * Determine whether the user can access purchase requests for a company.
     */
    public function canAccessPurchaseRequestsFor(string $company): bool
    {
        return $this->canCreatePurchaseRequestsFor($company)
            || $this->canSignPurchaseRequestsFor($company);
    }

    /**
     * Determine whether the user can manage salary slips.
     */
    public function canManageSalarySlips(): bool
    {
        return $this->isSuperadmin() || $this->belongsToDivision('hr');
    }

    /**
     * Determine whether the user is a superadmin.
     */
    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /**
     * Scope the query to administrator accounts.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereHas(
            'employee',
            fn (Builder $query): Builder => $query->whereIn('role', ['admin', 'superadmin']),
        );
    }

    /**
     * Get the employee name.
     *
     * @return Attribute<string|null, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->employee?->name);
    }

    /**
     * Get the employee role.
     *
     * @return Attribute<string|null, never>
     */
    protected function role(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->employee?->role);
    }

    /**
     * Get the employee signature position.
     *
     * @return Attribute<string|null, never>
     */
    protected function position(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->employee?->position);
    }

    /**
     * Get the employee division.
     *
     * @return Attribute<string|null, never>
     */
    protected function division(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->employee?->division);
    }

    /**
     * Get the employee additional divisions.
     *
     * @return Attribute<array<int, string>, never>
     */
    protected function additionalDivisions(): Attribute
    {
        return Attribute::get(fn (): array => $this->employee?->additional_divisions ?? []);
    }

    /**
     * Get all divisions this user belongs to.
     *
     * @return array<int, string>
     */
    public function allDivisions(): array
    {
        return $this->employee?->allDivisions()
            ?? (filled($this->division) ? [(string) $this->division] : []);
    }

    /**
     * Check whether the user belongs to the given division.
     */
    public function belongsToDivision(?string $division): bool
    {
        if (blank($division)) {
            return true;
        }

        return $this->employee?->belongsToDivision($division)
            ?? ($this->division === $division);
    }

    /**
     * Determine whether the user can create purchase requests for the given division.
     */
    public function canCreatePurchaseRequestsForDivision(string $division): bool
    {
        return $this->belongsToDivision($division);
    }

    /**
     * Get the company that owns the employee account.
     *
     * @return Attribute<string|null, never>
     */
    protected function company(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->employee?->company);
    }

    /**
     * Get the employee additional companies.
     *
     * @return Attribute<array<int, string>, never>
     */
    protected function additionalCompanies(): Attribute
    {
        return Attribute::get(fn (): array => $this->employee?->additional_companies ?? []);
    }

    /**
     * Get all companies this user belongs to.
     *
     * @return array<int, string>
     */
    public function allCompanies(): array
    {
        $companies = $this->employee?->allCompanies()
            ?? (filled($this->company) ? [(string) $this->company] : []);

        foreach (['lbi', 'lba'] as $comp) {
            if ($this->canSignPurchaseRequestsFor($comp) || $this->canCreatePurchaseRequestsFor($comp)) {
                $companies[] = $comp;
            }
        }

        return array_values(array_unique(array_filter($companies)));
    }

    /**
     * Check whether the user belongs to the given company.
     */
    public function belongsToCompany(?string $company): bool
    {
        if (blank($company)) {
            return true;
        }

        return in_array($company, $this->allCompanies(), true);
    }

    /**
     * Get the signature as a base64 data URL.
     */
    public function getSignatureDataUrl(): ?string
    {
        if (blank($this->signature_path)) {
            return null;
        }

        if (! Storage::disk('local')->exists($this->signature_path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($this->signature_path) ?? 'image/png';
        $contents = Storage::disk('local')->get($this->signature_path);

        return "data:{$mime};base64,".base64_encode($contents);
    }
}
