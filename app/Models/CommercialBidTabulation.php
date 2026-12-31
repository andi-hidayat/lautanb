<?php

namespace App\Models;

use Database\Factories\CommercialBidTabulationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'description',
    'products',
    'company',
    'purchase_plan_item_id',
    'selection_rationale',
])]
class CommercialBidTabulation extends Model
{
    /** @use HasFactory<CommercialBidTabulationFactory> */
    use HasFactory;

    protected $table = 'product_comparisons';

    /**
     * Get the planned item this tabulation was requested for.
     *
     * @return BelongsTo<PurchasePlanItem, $this>
     */
    public function purchasePlanItem(): BelongsTo
    {
        return $this->belongsTo(PurchasePlanItem::class);
    }

    /**
     * Get purchase request items created from this tabulation.
     *
     * @return HasMany<PurchaseRequestItem, $this>
     */
    public function purchaseRequestItems(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class, 'product_comparison_id');
    }

    /**
     * Get the single offer selected for this tabulation.
     *
     * @return array<string, mixed>|null
     */
    public function selectedOffer(): ?array
    {
        $selectedOffers = collect($this->products ?? [])
            ->filter(fn (mixed $offer): bool => is_array($offer) && (bool) ($offer['is_selected'] ?? false))
            ->values();

        return $selectedOffers->count() === 1 ? $selectedOffers->first() : null;
    }

    /**
     * Determine whether the tabulation can be added to a purchase request.
     */
    public function isReadyForPurchaseRequest(): bool
    {
        $selectedOffer = $this->selectedOffer();
        $purchasePlanItem = $this->purchasePlanItem;

        return $this->purchase_plan_item_id !== null
            && $purchasePlanItem !== null
            && $purchasePlanItem->purchasePlan?->company === $this->company
            && $selectedOffer !== null
            && filled($selectedOffer['product_name'] ?? null)
            && filled($selectedOffer['supplier_name'] ?? null)
            && is_numeric($selectedOffer['unit_price'] ?? null)
            && filled($this->selection_rationale);
    }

    /**
     * @return array<int, array{name: string, values: array<int, string>}>
     */
    public function commercialBidTabulationMatrix(): array
    {
        $products = array_values(array_filter($this->products ?? [], 'is_array'));
        $criteria = [];

        foreach ($products as $productIndex => $product) {
            if (! is_array($product)) {
                continue;
            }

            $specifications = $product['specifications'] ?? [];

            if (! is_array($specifications)) {
                continue;
            }

            foreach ($specifications as $specification) {
                if (! is_array($specification)) {
                    continue;
                }

                $name = $specification['name'] ?? null;

                if (! is_string($name)) {
                    continue;
                }

                $name = trim($name);

                if ($name === '') {
                    continue;
                }

                $key = Str::lower($name);
                $criteria[$key] ??= [
                    'name' => $name,
                    'values' => array_fill(0, count($products), '-'),
                ];
                $value = $specification['value'] ?? null;
                $criteria[$key]['values'][$productIndex] = is_scalar($value) && filled($value)
                    ? (string) $value
                    : '-';
            }
        }

        $rows = array_values($criteria);
        $commercialRows = [
            [
                'name' => 'Quoted Unit Price',
                'value' => fn (array $offer): ?string => is_numeric($offer['unit_price'] ?? null)
                    ? PurchasePlan::formatRupiah((float) $offer['unit_price'])
                    : null,
            ],
            [
                'name' => 'Quotation Number',
                'value' => fn (array $offer): ?string => filled($offer['quote_number'] ?? null)
                    ? (string) $offer['quote_number']
                    : null,
            ],
            [
                'name' => 'Quotation Date',
                'value' => fn (array $offer): ?string => filled($offer['quote_date'] ?? null)
                    ? (string) $offer['quote_date']
                    : null,
            ],
            [
                'name' => 'Valid Until',
                'value' => fn (array $offer): ?string => filled($offer['valid_until'] ?? null)
                    ? (string) $offer['valid_until']
                    : null,
            ],
            [
                'name' => 'Shipping Cost',
                'value' => fn (array $offer): ?string => is_numeric($offer['shipping_cost'] ?? null)
                    ? PurchasePlan::formatRupiah((float) $offer['shipping_cost'])
                    : null,
            ],
            [
                'name' => 'Tax',
                'value' => fn (array $offer): ?string => is_numeric($offer['tax_amount'] ?? null)
                    ? PurchasePlan::formatRupiah((float) $offer['tax_amount'])
                    : null,
            ],
            [
                'name' => 'Total Quoted Cost',
                'value' => fn (array $offer): ?string => $this->formatOfferTotalCost($offer),
            ],
            [
                'name' => 'Selected Offer',
                'value' => fn (array $offer): ?string => (bool) ($offer['is_selected'] ?? false) ? 'Selected' : null,
            ],
        ];

        foreach ($commercialRows as $commercialRow) {
            $values = array_map($commercialRow['value'], $products);

            if (collect($values)->contains(fn (?string $value): bool => $value !== null)) {
                $rows[] = [
                    'name' => $commercialRow['name'],
                    'values' => array_map(fn (?string $value): string => $value ?? '-', $values),
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $offer
     */
    private function formatOfferTotalCost(array $offer): ?string
    {
        if (! is_numeric($offer['unit_price'] ?? null)) {
            return null;
        }

        $quantity = max(1, (int) ($this->purchasePlanItem?->quantity ?? 1));
        $totalCost = (float) $offer['unit_price'] * $quantity
            + (float) ($offer['shipping_cost'] ?? 0)
            + (float) ($offer['tax_amount'] ?? 0);

        return PurchasePlan::formatRupiah($totalCost);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'products' => 'array',
        ];
    }
}
