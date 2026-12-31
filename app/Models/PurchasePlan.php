<?php

namespace App\Models;

use Database\Factories\PurchasePlanFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'purchase_item_name',
    'description',
    'purpose',
    'year',
    'created_by',
    'company',
    'document_type',
    'order_number',
    'order_date',
    'recipient_name',
    'recipient_address',
    'recipient_phone',
    'attention',
    'requisition_number',
    'quotation_number',
    'delivery_terms',
    'payment_terms',
    'special_comments',
    'tax_percentage',
    'tax_amount',
    'pph_amount',
    'creator_signature',
])]
class PurchasePlan extends Model
{
    public const string APPROVAL_STATUS_PENDING = 'pending';

    public const string APPROVAL_STATUS_APPROVED = 'approved';

    public const string APPROVAL_STATUS_REJECTED = 'rejected';

    /** @use HasFactory<PurchasePlanFactory> */
    use HasFactory;

    /**
     * Get the items required by the purchase plan.
     *
     * @return HasMany<PurchasePlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchasePlanItem::class);
    }

    /**
     * Get the user who created the purchase plan.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the president director who signed this plan.
     *
     * @return BelongsTo<User, $this>
     */
    public function presidentDirectorSignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'president_director_signed_by');
    }

    /**
     * Get the user who rejected this plan.
     *
     * @return BelongsTo<User, $this>
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /**
     * Determine whether a president director can sign this plan.
     */
    public function canBeSignedBy(?User $user): bool
    {
        return $user !== null
            && $this->approval_status === self::APPROVAL_STATUS_PENDING
            && $user->employee?->position === 'president_director';
    }

    /**
     * Determine whether a president director can reject this plan.
     */
    public function canBeRejectedBy(?User $user): bool
    {
        return $this->canBeSignedBy($user);
    }

    /**
     * Approve the plan with the president director's signature.
     */
    public function signByPresidentDirector(User $user, string $signature): void
    {
        if (blank($signature) || preg_match('/^data:image\/(?:png|jpeg);base64,[A-Za-z0-9+\/]+=*$/D', $signature) !== 1) {
            throw ValidationException::withMessages([
                'signature' => 'Tanda tangan wajib diisi dengan gambar yang valid.',
            ]);
        }

        DB::transaction(function () use ($user, $signature): void {
            $plan = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $plan->canBeSignedBy($user)) {
                throw new AuthorizationException('Anda tidak berwenang menandatangani Order Plan ini.');
            }

            $plan->forceFill([
                'approval_status' => self::APPROVAL_STATUS_APPROVED,
                'president_director_signature' => $signature,
                'president_director_signed_by' => $user->id,
                'president_director_signed_at' => now(),
            ])->save();
        });

        $this->refresh();
    }

    /**
     * Reject the plan with a required reason.
     */
    public function rejectByPresidentDirector(User $user, string $reason): void
    {
        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($user, $reason): void {
            $plan = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $plan->canBeRejectedBy($user)) {
                throw new AuthorizationException('Anda tidak berwenang menolak Order Plan ini.');
            }

            $plan->forceFill([
                'approval_status' => self::APPROVAL_STATUS_REJECTED,
                'rejection_reason' => $reason,
                'rejected_by' => $user->id,
                'rejected_at' => now(),
            ])->save();
        });

        $this->refresh();
    }

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'tax_percentage' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'pph_amount' => 'decimal:2',
            'president_director_signed_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * Store a description that has no visible content as null.
     *
     * @return Attribute<never, ?string>
     */
    protected function description(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => static::normalizeRichText($value));
    }

    /**
     * Store a purpose that has no visible content as null.
     *
     * @return Attribute<never, ?string>
     */
    protected function purpose(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => static::normalizeRichText($value));
    }

    /**
     * Sum the total cost of the given raw item states.
     *
     * @param  array<int|string, array<string, mixed>>|null  $items
     */
    public static function calculateItemsTotalCost(?array $items): float
    {
        return (float) collect($items ?? [])
            ->sum(fn (array $item): float => PurchasePlanItem::calculateTotalCost($item));
    }

    /**
     * Format an amount as Indonesian rupiah without decimals.
     */
    public static function formatRupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Turn the empty paragraphs left behind by the rich editor into null.
     */
    protected static function normalizeRichText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Content that renders a box, an image, or a rule is never considered empty.
        if (preg_match('/<(img|hr|iframe|video|audio|svg|table)\b/i', $value) === 1) {
            return $value;
        }

        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Drop whitespace, non-breaking spaces, and zero-width characters.
        $text = (string) preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $text);

        return $text === '' ? null : $value;
    }
}
