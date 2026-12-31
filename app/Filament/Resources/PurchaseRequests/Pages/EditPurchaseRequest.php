<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Actions\CommercialBidTabulations\ValidatePurchaseRequestCommercialBidTabulationSources;
use App\Actions\PurchaseRequests\GeneratePurchaseRequestPacket;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\PurchaseRequests\Actions\PurchaseRequestApprovalActions;
use App\Filament\Resources\PurchaseRequests\Actions\PurchaseRequestPacketActions;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Filament\Resources\PurchaseRequests\Schemas\PurchaseRequestForm;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EditPurchaseRequest extends EditRecord
{
    protected static string $resource = PurchaseRequestResource::class;

    private ?string $submittedApprovalSignature = null;

    /**
     * @var array<int, string>
     */
    private array $removedAttachmentPaths = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $data = PurchaseRequestForm::mergeAttachmentUploadFields($data);
        $data = PurchaseRequestForm::normalizeItemReferences($data);
        $user = Auth::user();
        $accountPaymentMode = $record->account_payment_mode ?? 'single';

        if ($user instanceof User && $user->canUsePerItemPaymentAccounts()) {
            $usePerItemAccounts = (bool) ($data['use_per_item_accounts'] ?? ($accountPaymentMode === 'per_item'));
            $accountPaymentMode = $usePerItemAccounts ? 'per_item' : 'single';
        }

        unset($data['use_per_item_accounts']);
        $data['account_payment_mode'] = $accountPaymentMode;

        foreach ($record->signingPositions() as $position) {
            $field = $position->signatureField();

            if (! array_key_exists($field, $data)) {
                continue;
            }

            $existingSignature = $record->getAttribute($field);
            $submittedSignature = $data[$field];

            if ($submittedSignature === $existingSignature || blank($submittedSignature)) {
                continue;
            }

            if (filled($existingSignature)) {
                throw new AuthorizationException('Tanda tangan yang sudah tersimpan tidak dapat diubah.');
            }

            if ($position === SignaturePosition::User) {
                if (
                    ! $user instanceof User
                    || ! $user->canCreatePurchaseRequestsFor((string) $record->company)
                    || ! $record->userMatchesPosition($user, $position)
                ) {
                    throw new AuthorizationException('Hanya pemohon yang dapat menambahkan tanda tangan pemohon.');
                }

                continue;
            }

            if ($position !== $record->currentSignaturePosition() || ! $record->canBeApprovedBy($user)) {
                throw new AuthorizationException('Tanda tangan hanya dapat diberikan pada tahap persetujuan yang sedang aktif.');
            }

            $this->submittedApprovalSignature = (string) $submittedSignature;
        }

        foreach ([
            'requested_by',
            'company',
            'approval_flow',
            'approval_steps',
            'division',
            'document_number',
            'revision_number',
            'issue_date',
            'effective_date',
            'purchase_request_number',
        ] as $attribute) {
            $data[$attribute] = $record->getAttribute($attribute);
        }

        if (! PurchaseRequestForm::canEditRequesterFields($record)) {
            foreach ([
                'title',
                'description',
                'comment',
                'purchase_tipe',
                'pay_to',
                'bank_merchant_name',
                'account_number',
                'account_payment_mode',
                'attachments',
            ] as $field) {
                $data[$field] = $field === 'account_payment_mode'
                    ? ($record->account_payment_mode ?? 'single')
                    : $record->getAttribute($field);
            }
        }

        if (
            ! PurchaseRequestForm::canEditRequesterFields($record)
            || ! $user instanceof User
            || ! $user->canUsePerItemPaymentAccounts()
        ) {
            $existingItems = $record->items()->get()->keyBy('id');

            foreach ($data['items'] ?? [] as $key => $itemData) {
                $existingItem = $existingItems->get($itemData['id'] ?? null);

                foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                    $data['items'][$key][$field] = $existingItem?->getAttribute($field);
                }
            }
        }

        if (PurchaseRequestForm::canEditRequesterFields($record)) {
            if ($accountPaymentMode === 'single') {
                foreach ($data['items'] ?? [] as $key => $itemData) {
                    foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                        $data['items'][$key][$field] = null;
                    }
                }
            } else {
                foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                    $data[$field] = null;
                }
            }
        }

        app(ValidatePurchaseRequestCommercialBidTabulationSources::class)->handle(
            $data['items'] ?? [],
            (string) $record->company,
        );

        if (
            PurchaseRequestForm::canEditRequesterFields($record)
            && array_key_exists('attachments', $data)
        ) {
            $submittedAttachments = is_array($data['attachments']) ? $data['attachments'] : [];
            $this->removedAttachmentPaths = array_values(array_diff(
                $record->attachments ?? [],
                $submittedAttachments,
            ));
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        foreach ($this->removedAttachmentPaths as $path) {
            if (
                Storage::disk('local')->exists($path)
                && ! Storage::disk('local')->delete($path)
            ) {
                throw new RuntimeException('Lampiran yang dihapus tidak dapat dibersihkan dari penyimpanan.');
            }
        }

        $this->removedAttachmentPaths = [];

        if ($record->status === PurchaseRequestStatus::Rejected) {
            $user = Auth::user();

            if (! $user instanceof User) {
                throw new AuthorizationException('Pengguna harus masuk untuk mengajukan ulang permintaan.');
            }

            $record->resubmit($user);
            $firstApprovalPosition = $record->signingPositions()[1] ?? null;
            $firstApprovalLabel = $firstApprovalPosition?->getLabel() ?? 'tahap pertama';

            Notification::make()
                ->title('Permintaan Diperbarui & Diajukan Ulang')
                ->body('Perubahan Anda telah disimpan dan permintaan otomatis diajukan ulang ke '.$firstApprovalLabel.'.')
                ->success()
                ->send();

            return;
        }

        if ($this->submittedApprovalSignature !== null) {
            $user = Auth::user();

            if (! $user instanceof User) {
                throw new AuthorizationException('Pengguna harus masuk untuk menyetujui permintaan.');
            }

            $record->approve($user, $this->submittedApprovalSignature);

            if ($record->isFullyApprovedByPresidentDirector()) {
                app(GeneratePurchaseRequestPacket::class)->handle($record);
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            PurchaseRequestPacketActions::makeDownloadAction(),
            PurchaseRequestPacketActions::makeGenerateAction(),
            PurchaseRequestApprovalActions::makeRejectAction(),
            PurchaseRequestApprovalActions::makeResubmitAction(),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
