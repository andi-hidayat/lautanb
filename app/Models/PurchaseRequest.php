<?php

namespace App\Models;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

#[Fillable([
    'title',
    'needed_at',
    'requested_by',
    'description',
    'comment',
    'purchase_tipe',
    'pay_to',
    'bank_merchant_name',
    'account_number',
    'account_payment_mode',
    'total_cost',
    'status',
    'approval_round',
    'user_signature',
    'hr_lba_signature',
    'hr_lbi_signature',
    'legal_lba_signature',
    'legal_lbi_signature',
    'accounting_staff_lba_signature',
    'accounting_staff_lbi_signature',
    'finance_senior_staff_lbi_signature',
    'accounting_supervisor_lbi_signature',
    'marketing_director_lba_signature',
    'finance_staff_lba_signature',
    'operational_staff_lba_signature',
    'operational_fleet_manager_lba_signature',
    'operational_fleet_director_lba_signature',
    'crewing_staff_lba_signature',
    'hr_supervisor_lbi_signature',
    'marketing_staff_lba_signature',
    'procurement_staff_lba_signature',
    'procurement_staff_lbi_signature',
    'marketing_manager_lbi_signature',
    'bod_director_lbi_signature',
    'president_director_lba_signature',
    'president_director_lbi_signature',
    'finance_signature',
    'accounting_signature',
    'accounting_spv_signature',
    'reviewer_signature',
    'director_signature',
    'finance_lba_signature',
    'finance_senior_lba_signature',
    'accounting_tax_signature',
    'ops_fleet_manager_signature',
    'director1_signature',
    'director2_signature',
    'director_main_signature',
    'rejection_reason',
    'rejected_by',
    'rejected_at',
    'rejected_at_stage',
    'division',
    'document_number',
    'revision_number',
    'issue_date',
    'effective_date',
    'purchase_request_number',
    'company',
    'approval_flow',
    'approval_steps',
    'attachments',
    'packet_pdf_path',
])]
class PurchaseRequest extends Model
{
    /**
     * Build a short-lived link to an attachment belonging to this request.
     */
    public function attachmentUrl(string $path): string
    {
        $attachmentDirectory = 'purchase-request-attachments/'.$this->requested_by.'/';
        $isPurchaseRequestAttachment = in_array($path, $this->attachments ?? [], true);

        if (
            ! in_array($path, $this->packetAttachmentPaths(), true)
            || ($isPurchaseRequestAttachment && ! str_starts_with($path, $attachmentDirectory))
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            throw new AuthorizationException('Lampiran tidak termasuk dalam permintaan ini.');
        }

        $disks = $isPurchaseRequestAttachment ? ['local'] : ['public', 'local'];

        foreach ($disks as $diskName) {
            $disk = Storage::disk($diskName);

            if (! $disk->exists($path)) {
                continue;
            }

            if ($diskName === 'local') {
                return $disk->temporaryUrl($path, now()->addMinutes(30));
            }

            return $disk->url($path);
        }

        throw new RuntimeException('File lampiran tidak ditemukan: '.basename($path).'.');
    }

    /**
     * Get the user who requested the purchase.
     *
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Get the payment recorded for this request.
     *
     * @return HasOne<PurchaseRequestPayment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(PurchaseRequestPayment::class);
    }

    /**
     * Get the user who rejected the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /**
     * Get the items in the purchase request.
     *
     * @return HasMany<PurchaseRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    /**
     * Get the files included with this request's PDF packet.
     *
     * @return array<int, array{path: string, title: string}>
     */
    public function packetAttachmentEntries(): array
    {
        $this->loadMissing('items.commercialBidTabulation.purchasePlanItem');

        $entries = [];

        foreach ($this->items as $item) {
            $commercialBidTabulation = $item->commercialBidTabulation;
            $planItem = $commercialBidTabulation?->purchasePlanItem;

            if ($planItem !== null) {
                $this->appendPacketAttachmentEntries(
                    $entries,
                    $planItem->attachment,
                    'Purchase Plan: '.$planItem->item_name,
                );
            }

            foreach ($commercialBidTabulation?->products ?? [] as $offer) {
                if (! is_array($offer)) {
                    continue;
                }

                $this->appendPacketAttachmentEntries(
                    $entries,
                    $offer['attachment'] ?? null,
                    'Commercial Bid Tabulation: '.($offer['product_name'] ?? $commercialBidTabulation->title ?? 'Penawaran')
                        .' — '.($offer['supplier_name'] ?? 'Supplier'),
                );
            }
        }

        $this->appendPacketAttachmentEntries($entries, $this->attachments, 'Lampiran PR');

        return array_values($entries);
    }

    /**
     * Get the paths of all files included with this request's PDF packet.
     *
     * @return array<int, string>
     */
    public function packetAttachmentPaths(): array
    {
        return array_column($this->packetAttachmentEntries(), 'path');
    }

    /**
     * @param  array<string, array{path: string, title: string}>  $entries
     */
    private function appendPacketAttachmentEntries(array &$entries, mixed $paths, string $title): void
    {
        if ($paths === null || $paths === '') {
            return;
        }

        foreach (is_array($paths) ? $paths : [$paths] as $path) {
            if (! is_string($path) || blank($path)) {
                throw new RuntimeException('Lampiran tersimpan memiliki format path yang tidak valid.');
            }

            $entries[$path] ??= [
                'path' => $path,
                'title' => $title,
            ];
        }
    }

    /**
     * Get the approval and rejection history for this request.
     *
     * @return HasMany<PurchaseRequestApprovalHistory, $this>
     */
    public function approvalHistories(): HasMany
    {
        return $this->hasMany(PurchaseRequestApprovalHistory::class)
            ->with('actor')
            ->orderBy('id');
    }

    /**
     * Sum the total cost of the given raw item states.
     *
     * @param  array<int|string, array<string, mixed>>|null  $items
     */
    public static function calculateItemsTotalCost(?array $items): float
    {
        return (float) collect($items ?? [])
            ->sum(fn (array $item): float => PurchaseRequestItem::calculateTotalCost($item));
    }

    /**
     * Format an amount as Indonesian rupiah without decimals.
     */
    public static function formatRupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Determine whether the given position has signed this request.
     */
    public function hasSignature(SignaturePosition $position): bool
    {
        return filled($this->signatureValueFor($position));
    }

    /**
     * Get the signature positions required for this request.
     *
     * @return array<int, SignaturePosition>
     */
    public function signingPositions(): array
    {
        return array_map(
            static fn (array $step): SignaturePosition => SignaturePosition::from($step['stage']),
            $this->approvalSteps(),
        );
    }

    /**
     * @return array<int, array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string, legacy_stage?: string}>
     */
    public function approvalSteps(): array
    {
        $approvalSteps = $this->getAttribute('approval_steps');

        if (! is_array($approvalSteps)) {
            return PurchaseRequestDocumentSetting::defaultApprovalStepsFor(
                $this->approval_flow === 'lba' ? 'lba' : (string) $this->company,
                (string) $this->division,
            );
        }

        return PurchaseRequestDocumentSetting::normalizeApprovalSteps(
            $approvalSteps,
            (string) $this->company,
        );
    }

    /**
     * @return array{stage: string, approver_type: string, position: ?string, division: ?string, company?: ?string, signer_name: ?string, legacy_stage?: string}|null
     */
    public function approvalStep(SignaturePosition $position): ?array
    {
        foreach ($this->approvalSteps() as $step) {
            if (($step['stage'] ?? null) === $position->value) {
                return $step;
            }
        }

        return null;
    }

    public function signerNameFor(SignaturePosition $position): ?string
    {
        $step = $this->approvalStep($position);

        return $step === null
            ? null
            : PurchaseRequestDocumentSetting::signerNameForStep($step, (string) $this->company);
    }

    public function currentSignaturePosition(): ?SignaturePosition
    {
        $statusPosition = $this->status?->expectedSignaturePosition();

        if ($statusPosition === null) {
            return null;
        }

        $positions = $this->signingPositions();

        if (in_array($statusPosition, $positions, true)) {
            return $statusPosition;
        }

        foreach ($this->approvalSteps() as $step) {
            if (($step['legacy_stage'] ?? null) === $statusPosition->value) {
                return SignaturePosition::tryFrom((string) ($step['stage'] ?? ''));
            }
        }

        if ($this->getAttribute('approval_steps') === null) {
            foreach (array_slice($positions, 1) as $position) {
                if (! $this->hasSignature($position)) {
                    return $position;
                }
            }
        }

        return null;
    }

    private function signatureValueFor(SignaturePosition $position): mixed
    {
        $signature = $this->getAttribute($position->signatureField());

        if (filled($signature)) {
            return $signature;
        }

        $step = $this->approvalStep($position);
        $legacyStage = (string) ($step['legacy_stage'] ?? '');

        return filled($legacyStage)
            ? $this->getAttribute($legacyStage.'_signature')
            : null;
    }

    /**
     * Determine whether the request has completed approval and every required signature.
     */
    public function isFullyApprovedAndSigned(): bool
    {
        return $this->status === PurchaseRequestStatus::Approved
            && collect($this->signingPositions())
                ->every(fn (SignaturePosition $position): bool => $this->hasSignature($position));
    }

    /**
     * Determine whether a president director completed the final approval step.
     */
    public function isFullyApprovedByPresidentDirector(): bool
    {
        $finalPosition = collect($this->signingPositions())->last();
        $presidentDirectorPosition = match ($this->company) {
            'lba' => SignaturePosition::PresidentDirectorLba,
            'lbi' => SignaturePosition::PresidentDirectorLbi,
            default => null,
        };

        return $this->isFullyApprovedAndSigned()
            && $finalPosition === $presidentDirectorPosition;
    }

    /**
     * Determine if a user can approve the request at its current stage.
     */
    public function canBeApprovedBy(?User $user): bool
    {
        if ($user === null || $this->status === PurchaseRequestStatus::Approved || $this->status === PurchaseRequestStatus::Rejected) {
            return false;
        }

        $position = $this->currentSignaturePosition();

        if ($position === null || ! in_array($position, $this->signingPositions(), true)) {
            return false;
        }

        $previousPosition = $this->previousPosition($position);

        if ($previousPosition !== null && ! $this->hasSignature($previousPosition)) {
            return false;
        }

        return $user->canSignPurchaseRequestsFor((string) $this->company)
            && ($this->userMatchesPosition($user, $position) || $user->isStaff());
    }

    /**
     * Determine if a user can reject the request at its current stage.
     */
    public function canBeRejectedBy(?User $user): bool
    {
        return $this->canBeApprovedBy($user);
    }

    /**
     * Determine if a user can resubmit this rejected request.
     */
    public function canBeResubmittedBy(?User $user): bool
    {
        if ($user === null || $this->status !== PurchaseRequestStatus::Rejected) {
            return false;
        }

        return (int) $user->id === (int) $this->requested_by
            && $user->canCreatePurchaseRequestsFor((string) $this->company);
    }

    /**
     * Check whether a user matches the required signature position.
     */
    public function userMatchesPosition(User $user, SignaturePosition $position): bool
    {
        $step = $this->approvalStep($position);

        if ($step === null) {
            return false;
        }

        return $step['approver_type'] === 'requester'
            ? (int) $user->id === (int) $this->requested_by
            : PurchaseRequestDocumentSetting::stepMatchesUser($step, $user, (string) $this->company);
    }

    /**
     * Approve the request by the current user with the given signature.
     */
    public function approve(User $user, string $signature): void
    {
        if (blank($signature)) {
            throw ValidationException::withMessages([
                'signature' => 'Tanda tangan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($user, $signature): void {
            $request = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $request->canBeApprovedBy($user)) {
                throw new AuthorizationException('Anda tidak berwenang menyetujui permintaan ini pada tahap saat ini.');
            }

            $position = $request->currentSignaturePosition();

            if ($position === null) {
                throw new AuthorizationException('Permintaan ini tidak memiliki tahap persetujuan aktif.');
            }

            $nextStatus = $request->nextStatusFor($position);
            $request->approvalHistories()->create([
                'round' => $request->approval_round,
                'stage' => $position->value,
                'action' => 'approved',
                'actor_id' => $user->id,
                'signature' => $signature,
                'acted_at' => now(),
            ]);

            $request->update([
                $position->signatureField() => $signature,
                'status' => $nextStatus,
                'rejection_reason' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejected_at_stage' => null,
            ]);
        });

        $this->refresh();
    }

    /**
     * Reject the request with a mandatory reason.
     */
    public function reject(User $user, string $reason): void
    {
        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($user, $reason): void {
            $request = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $request->canBeRejectedBy($user)) {
                throw new AuthorizationException('Anda tidak berwenang menolak permintaan ini pada tahap saat ini.');
            }

            $position = $request->currentSignaturePosition();

            if ($position === null) {
                throw new AuthorizationException('Permintaan ini tidak memiliki tahap persetujuan aktif.');
            }

            $request->archiveCurrentApprovals();
            $rejectedAt = now();
            $request->approvalHistories()->create([
                'round' => $request->approval_round,
                'stage' => $position->value,
                'action' => 'rejected',
                'actor_id' => $user->id,
                'comments' => $reason,
                'acted_at' => $rejectedAt,
            ]);

            $request->update([
                'status' => PurchaseRequestStatus::Rejected,
                'rejection_reason' => $reason,
                'rejected_by' => $user->id,
                'rejected_at' => $rejectedAt,
                'rejected_at_stage' => $position->value,
            ]);
        });

        $this->refresh();
    }

    /**
     * Resubmit the rejected request to the first approval stage.
     */
    public function resubmit(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $request = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if (! $request->canBeResubmittedBy($user)) {
                throw new AuthorizationException('Anda tidak berwenang mengajukan ulang permintaan ini.');
            }

            $request->archiveCurrentApprovals();
            $request->archiveCurrentRejection();
            $request->approvalHistories()->create([
                'round' => $request->approval_round,
                'stage' => SignaturePosition::User->value,
                'action' => 'resubmitted',
                'actor_id' => $user->id,
                'acted_at' => now(),
            ]);

            $signatureData = [];

            foreach ($request->signingPositions() as $position) {
                if ($position !== SignaturePosition::User) {
                    $signatureData[$position->signatureField()] = null;
                    $legacyStage = (string) ($request->approvalStep($position)['legacy_stage'] ?? '');

                    if (filled($legacyStage)) {
                        $signatureData[$legacyStage.'_signature'] = null;
                    }
                }
            }

            $firstApprovalPosition = $request->signingPositions()[1] ?? null;

            if ($firstApprovalPosition === null) {
                throw new AuthorizationException('Permintaan ini tidak memiliki alur persetujuan yang dapat diajukan ulang.');
            }

            $request->update([
                ...$signatureData,
                'status' => $request->statusForPosition($firstApprovalPosition),
                'approval_round' => $request->approval_round + 1,
                'rejection_reason' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejected_at_stage' => null,
            ]);
        });

        $this->refresh();
    }

    private function archiveCurrentApprovals(): void
    {
        foreach ($this->signingPositions() as $position) {
            if ($position === SignaturePosition::User) {
                continue;
            }

            $signature = $this->signatureValueFor($position);

            if (blank($signature) || $this->approvalHistories()
                ->where('round', $this->approval_round)
                ->where('stage', $position->value)
                ->where('action', 'approved')
                ->exists()) {
                continue;
            }

            $this->approvalHistories()->create([
                'round' => $this->approval_round,
                'stage' => $position->value,
                'action' => 'approved',
                'signature' => $signature,
                'acted_at' => $this->updated_at ?? now(),
            ]);
        }
    }

    private function previousPosition(SignaturePosition $position): ?SignaturePosition
    {
        $positions = $this->signingPositions();
        $index = array_search($position, $positions, true);

        return $index === false || $index === 0 ? null : $positions[$index - 1];
    }

    private function nextStatusFor(SignaturePosition $position): PurchaseRequestStatus
    {
        $positions = $this->signingPositions();
        $index = array_search($position, $positions, true);

        if ($index === false) {
            throw new AuthorizationException('Tahap persetujuan tidak ditemukan pada alur permintaan ini.');
        }

        $nextPosition = $positions[$index + 1] ?? null;

        return $nextPosition === null
            ? PurchaseRequestStatus::Approved
            : $this->statusForPosition($nextPosition);
    }

    private function statusForPosition(SignaturePosition $position): PurchaseRequestStatus
    {
        return PurchaseRequestStatus::forSignaturePosition($position)
            ?? throw new AuthorizationException('Tahap persetujuan tidak memiliki status yang valid.');
    }

    private function archiveCurrentRejection(): void
    {
        if (blank($this->rejection_reason) || $this->approvalHistories()
            ->where('round', $this->approval_round)
            ->where('action', 'rejected')
            ->exists()) {
            return;
        }

        $this->approvalHistories()->create([
            'round' => $this->approval_round,
            'stage' => $this->rejected_at_stage ?? 'approval',
            'action' => 'rejected',
            'actor_id' => $this->rejected_by,
            'comments' => $this->rejection_reason,
            'acted_at' => $this->rejected_at ?? now(),
        ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PurchaseRequestStatus::class,
            'approval_round' => 'integer',
            'approval_steps' => 'array',
            'attachments' => 'array',
            'needed_at' => 'date',
            'issue_date' => 'date',
            'effective_date' => 'date',
            'total_cost' => 'decimal:2',
            'rejected_at' => 'datetime',
        ];
    }
}
