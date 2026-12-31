<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Fillable([
    'purchase_request_id',
    'paid_at',
    'amount',
    'payment_method',
    'proof_path',
    'recorded_by',
])]
class PurchaseRequestPayment extends Model
{
    public const array PAYMENT_METHODS = [
        'bank_transfer' => 'Transfer bank',
        'cash' => 'Tunai',
        'other' => 'Lainnya',
    ];

    /**
     * Get the purchase request paid by this payment.
     *
     * @return BelongsTo<PurchaseRequest, $this>
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /**
     * Get the user who recorded this payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Get a short-lived URL for the private proof file.
     */
    public function proofUrl(): string
    {
        $expectedDirectory = 'purchase-request-payment-proofs/'.$this->purchase_request_id.'/';
        $path = $this->proof_path;

        if (
            ! str_starts_with($path, $expectedDirectory)
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            throw new AuthorizationException('Bukti pembayaran tidak termasuk dalam PERDA ini.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            throw new RuntimeException('File bukti pembayaran tidak ditemukan: '.basename($path).'.');
        }

        return $disk->temporaryUrl($path, now()->addMinutes(30));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_at' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}
