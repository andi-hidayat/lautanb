<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseRequestPacketController extends Controller
{
    public function __invoke(PurchaseRequest $purchaseRequest): StreamedResponse
    {
        $user = request()->user();

        abort_unless(
            $user instanceof User && $user->canAccessPurchaseRequestsFor((string) $purchaseRequest->company),
            404,
        );

        $path = $purchaseRequest->packet_pdf_path;

        abort_unless(
            $purchaseRequest->isFullyApprovedByPresidentDirector()
                && is_string($path)
                && Str::startsWith($path, 'purchase-request-packets/')
                && Storage::disk('local')->exists($path),
            404,
        );

        $filename = Str::slug($purchaseRequest->purchase_request_number ?: 'purchase-request-'.$purchaseRequest->getKey()).'.pdf';

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
