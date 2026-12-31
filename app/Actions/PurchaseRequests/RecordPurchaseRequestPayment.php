<?php

namespace App\Actions\PurchaseRequests;

use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestPayment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordPurchaseRequestPayment
{
    /**
     * @param  array{paid_at: string, payment_method: string, proof_path: string}  $data
     */
    public function handle(PurchaseRequest $purchaseRequest, User $user, array $data): PurchaseRequestPayment
    {
        $validated = Validator::make($data, [
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(array_keys(PurchaseRequestPayment::PAYMENT_METHODS))],
            'proof_path' => ['required', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($purchaseRequest, $user, $validated): PurchaseRequestPayment {
            $lockedRequest = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->getKey());

            if (! $user->isStaff() && ! $user->canAccessPurchaseRequestsFor((string) $lockedRequest->company)) {
                throw new AuthorizationException('Anda tidak berwenang mencatat pembayaran PERDA ini.');
            }

            if ($lockedRequest->status !== PurchaseRequestStatus::Approved) {
                throw ValidationException::withMessages([
                    'record' => 'Pembayaran hanya dapat dicatat untuk PERDA yang telah disetujui.',
                ]);
            }

            if ($lockedRequest->payment()->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Pembayaran untuk PERDA ini sudah pernah dicatat.',
                ]);
            }

            if ($lockedRequest->total_cost === null || (float) $lockedRequest->total_cost <= 0) {
                throw ValidationException::withMessages([
                    'record' => 'Total biaya PERDA harus lebih besar dari nol sebelum pembayaran dicatat.',
                ]);
            }

            $expectedDirectory = 'purchase-request-payment-proofs/'.$lockedRequest->getKey().'/';
            $proofPath = $validated['proof_path'];

            if (
                ! str_starts_with($proofPath, $expectedDirectory)
                || str_starts_with($proofPath, '/')
                || str_contains($proofPath, '..')
                || str_contains($proofPath, '\\')
                || ! Storage::disk('local')->exists($proofPath)
            ) {
                throw ValidationException::withMessages([
                    'proof_path' => 'Bukti pembayaran yang diunggah tidak valid.',
                ]);
            }

            return $lockedRequest->payment()->create([
                'paid_at' => $validated['paid_at'],
                'amount' => $lockedRequest->total_cost,
                'payment_method' => $validated['payment_method'],
                'proof_path' => $proofPath,
                'recorded_by' => $user->getKey(),
            ]);
        });
    }
}
