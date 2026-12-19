<?php

namespace App\Models;

use Database\Factories\OfficeSupplyIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'office_supply_id',
    'office_supply_request_id',
    'quantity',
    'reason',
    'user_name',
    'location',
    'company',
    'issued_by',
])]
class OfficeSupplyIssue extends Model
{
    /** @use HasFactory<OfficeSupplyIssueFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<OfficeSupply, $this>
     */
    public function officeSupply(): BelongsTo
    {
        return $this->belongsTo(OfficeSupply::class);
    }

    /**
     * @return BelongsTo<OfficeSupplyRequest, $this>
     */
    public function officeSupplyRequest(): BelongsTo
    {
        return $this->belongsTo(OfficeSupplyRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }
}
