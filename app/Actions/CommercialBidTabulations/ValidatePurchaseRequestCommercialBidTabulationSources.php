<?php

namespace App\Actions\CommercialBidTabulations;

use App\Models\CommercialBidTabulation;
use Illuminate\Validation\ValidationException;

class ValidatePurchaseRequestCommercialBidTabulationSources
{
    /**
     * Ensure linked tabulations are ready and belong to this purchase request's company.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public function handle(array $items, string $company): void
    {
        $seenCommercialBidTabulationIds = [];

        foreach ($items as $index => $item) {
            $commercialBidTabulationId = $item['product_comparison_id'] ?? null;

            if (blank($commercialBidTabulationId)) {
                continue;
            }

            $errorKey = 'data.items.'.$index.'.product_comparison_id';

            if (! is_numeric($commercialBidTabulationId)) {
                throw ValidationException::withMessages([
                    $errorKey => 'Commercial Bid Tabulation yang dipilih tidak valid.',
                ]);
            }

            $commercialBidTabulationId = (int) $commercialBidTabulationId;

            if (isset($seenCommercialBidTabulationIds[$commercialBidTabulationId])) {
                throw ValidationException::withMessages([
                    $errorKey => 'Commercial Bid Tabulation yang sama tidak dapat ditambahkan lebih dari sekali.',
                ]);
            }

            $commercialBidTabulation = CommercialBidTabulation::query()
                ->where('company', $company)
                ->with('purchasePlanItem.purchasePlan')
                ->find($commercialBidTabulationId);

            if ($commercialBidTabulation === null || ! $commercialBidTabulation->isReadyForPurchaseRequest()) {
                throw ValidationException::withMessages([
                    $errorKey => 'Commercial Bid Tabulation harus berasal dari Purchase Plan perusahaan yang sama dan memiliki satu penawaran terpilih.',
                ]);
            }

            $seenCommercialBidTabulationIds[$commercialBidTabulationId] = true;
        }
    }
}
