<?php

namespace App\Actions\ProductComparisons;

use App\Models\ProductComparison;
use Illuminate\Validation\ValidationException;

class ValidatePurchaseRequestSources
{
    /**
     * Ensure linked comparisons are ready and belong to this purchase request's company.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public function handle(array $items, string $company): void
    {
        $seenComparisonIds = [];

        foreach ($items as $index => $item) {
            $comparisonId = $item['product_comparison_id'] ?? null;

            if (blank($comparisonId)) {
                continue;
            }

            $errorKey = 'data.items.'.$index.'.product_comparison_id';

            if (! is_numeric($comparisonId)) {
                throw ValidationException::withMessages([
                    $errorKey => 'Perbandingan produk yang dipilih tidak valid.',
                ]);
            }

            $comparisonId = (int) $comparisonId;

            if (isset($seenComparisonIds[$comparisonId])) {
                throw ValidationException::withMessages([
                    $errorKey => 'Perbandingan produk yang sama tidak dapat ditambahkan lebih dari sekali.',
                ]);
            }

            $comparison = ProductComparison::query()
                ->where('company', $company)
                ->with('purchasePlanItem.purchasePlan')
                ->find($comparisonId);

            if ($comparison === null || ! $comparison->isReadyForPurchaseRequest()) {
                throw ValidationException::withMessages([
                    $errorKey => 'Perbandingan produk harus berasal dari Purchase Plan perusahaan yang sama dan memiliki satu penawaran terpilih.',
                ]);
            }

            $seenComparisonIds[$comparisonId] = true;
        }
    }
}
