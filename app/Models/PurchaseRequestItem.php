<?php

namespace App\Models;

use Database\Factories\PurchaseRequestItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_request_id',
    'item_required_name',
    'description',
    'product_comparison_id',
    'supplier_name',
    'pay_to',
    'bank_merchant_name',
    'account_number',
    'unit',
    'unit_price',
    'quantity',
    'shipping_cost',
    'tax_amount',
    'pph_amount',
    'reference',
    'total_cost',
])]
class PurchaseRequestItem extends Model
{
    /** @use HasFactory<PurchaseRequestItemFactory> */
    use HasFactory;

    /**
     * Get the purchase request that owns the item.
     *
     * @return BelongsTo<PurchaseRequest, $this>
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /**
     * Get the commercial bid tabulation used to source this request item.
     *
     * @return BelongsTo<CommercialBidTabulation, $this>
     */
    public function commercialBidTabulation(): BelongsTo
    {
        return $this->belongsTo(CommercialBidTabulation::class, 'product_comparison_id');
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::saved(function (self $item): void {
            $item->syncPurchaseRequestTotalCost();
        });

        static::deleted(function (self $item): void {
            $item->syncPurchaseRequestTotalCost();
        });
    }

    /**
     * Synchronize the parent purchase request's total cost.
     */
    public function syncPurchaseRequestTotalCost(): void
    {
        if ($this->purchase_request_id) {
            $totalCost = (float) static::query()
                ->where('purchase_request_id', $this->purchase_request_id)
                ->sum('total_cost');

            PurchaseRequest::query()
                ->where('id', $this->purchase_request_id)
                ->update(['total_cost' => $totalCost]);
        }
    }

    /**
     * Calculate the total cost of a single raw item state.
     *
     * @param  array<string, mixed>  $item
     */
    public static function calculateTotalCost(array $item): float
    {
        return (float) ($item['unit_price'] ?? 0) * (float) ($item['quantity'] ?? 0)
            + (float) ($item['shipping_cost'] ?? 0)
            + (float) ($item['tax_amount'] ?? 0)
            + (float) ($item['pph_amount'] ?? 0);
    }
}
