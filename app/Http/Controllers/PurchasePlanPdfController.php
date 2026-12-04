<?php

namespace App\Http\Controllers;

use App\Actions\PurchasePlans\RenderPurchasePlanPdf;
use App\Filament\Resources\PurchasePlans\PurchasePlanResource;
use App\Models\PurchasePlan;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PurchasePlanPdfController extends Controller
{
    /**
     * Download a Purchase Order or Service Order as a PDF.
     */
    public function __invoke(PurchasePlan $purchasePlan, RenderPurchasePlanPdf $renderer): Response
    {
        $purchasePlan = PurchasePlanResource::getEloquentQuery()
            ->with(['items', 'presidentDirectorSignedBy'])
            ->whereKey($purchasePlan->getKey())
            ->firstOrFail();

        $filename = Str::slug(str_replace('/', '-', (string) $purchasePlan->order_number))
            ?: 'purchase-order-'.$purchasePlan->getKey();

        return response($renderer->handle($purchasePlan), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
