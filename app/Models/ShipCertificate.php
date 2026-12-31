<?php

namespace App\Models;

use Database\Factories\ShipCertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ship_name',
    'ship_type',
    'company',
    'certificate_cost',
    'issued_at',
    'expires_at',
    'attachments',
    'created_by',
    'purchase_request_id',
])]
class ShipCertificate extends Model
{
    /** @use HasFactory<ShipCertificateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'certificate_cost' => 'decimal:2',
            'issued_at' => 'date',
            'expires_at' => 'date',
            'attachments' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function isExpiringSoon(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->gte(today())
            && $this->expires_at->lte(today()->addMonth());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function needsFundingRequest(): bool
    {
        return $this->purchase_request_id === null
            && ($this->isExpiringSoon() || $this->isExpired());
    }
}
