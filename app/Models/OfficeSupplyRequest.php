<?php

namespace App\Models;

use Database\Factories\OfficeSupplyRequestFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'office_supply_id',
    'quantity',
    'approved_quantity',
    'user_name',
    'location',
    'notes',
    'requested_by',
    'status',
    'reviewed_by',
    'reviewed_at',
])]
class OfficeSupplyRequest extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_APPROVED = 'approved';

    public const string STATUS_REJECTED = 'rejected';

    /** @use HasFactory<OfficeSupplyRequestFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<OfficeSupply, $this>
     */
    public function officeSupply(): BelongsTo
    {
        return $this->belongsTo(OfficeSupply::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasOne<OfficeSupplyIssue, $this>
     */
    public function issue(): HasOne
    {
        return $this->hasOne(OfficeSupplyIssue::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function approve(User $reviewer, ?int $approvedQuantity = null): void
    {
        if (! $reviewer->isStaff()) {
            throw new AuthorizationException('Only staff can approve office supply requests.');
        }

        DB::transaction(function () use ($reviewer, $approvedQuantity): void {
            $request = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $request->isPending()) {
                throw ValidationException::withMessages([
                    'record' => 'Hanya permintaan yang masih menunggu yang dapat disetujui.',
                ]);
            }

            $requestedQuantity = (int) $request->quantity;
            $quantity = $approvedQuantity ?? $requestedQuantity;

            if ($quantity < 1 || $quantity > $requestedQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah yang disetujui harus antara 1 dan jumlah yang diminta.',
                ]);
            }

            $officeSupply = OfficeSupply::query()
                ->lockForUpdate()
                ->findOrFail($request->office_supply_id);

            if ($quantity > $officeSupply->availableQuantity()) {
                throw ValidationException::withMessages([
                    'record' => 'Stok tidak cukup untuk menyetujui permintaan ini.',
                ]);
            }

            $requester = $request->requester;

            OfficeSupplyIssue::query()->create([
                'office_supply_id' => $officeSupply->id,
                'office_supply_request_id' => $request->id,
                'quantity' => $quantity,
                'reason' => filled($request->notes) ? $request->notes : 'Approved employee request',
                'user_name' => $request->user_name ?: ($requester?->name ?? $requester?->email),
                'location' => $request->location,
                'company' => $requester?->company,
                'issued_by' => $reviewer->id,
            ]);

            $request->approved_quantity = $quantity;
            $request->status = self::STATUS_APPROVED;
            $request->reviewed_by = $reviewer->id;
            $request->reviewed_at = now();
            $request->save();
        });
    }

    public function reject(User $reviewer): void
    {
        if (! $reviewer->isStaff()) {
            throw new AuthorizationException('Only staff can reject office supply requests.');
        }

        DB::transaction(function () use ($reviewer): void {
            $request = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $request->isPending()) {
                throw ValidationException::withMessages([
                    'record' => 'Hanya permintaan yang masih menunggu yang dapat ditolak.',
                ]);
            }

            $request->status = self::STATUS_REJECTED;
            $request->reviewed_by = $reviewer->id;
            $request->reviewed_at = now();
            $request->save();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'approved_quantity' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }
}
