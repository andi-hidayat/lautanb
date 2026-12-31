<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Actions\CommercialBidTabulations\ValidatePurchaseRequestCommercialBidTabulationSources;
use App\Actions\PurchaseRequests\IssuePurchaseRequestDocument;
use App\Actions\PurchaseRequests\PreparePurchasePlanAttachments;
use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\Concerns\PersistsCreateFormDraft;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Filament\Resources\PurchaseRequests\Schemas\PurchaseRequestForm;
use App\Models\ShipCertificate;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePurchaseRequest extends CreateRecord
{
    use PersistsCreateFormDraft;

    protected static string $resource = PurchaseRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected ?int $certificateId = null;

    public function getHeading(): string
    {
        return 'Create Request';
    }

    public function mount(): void
    {
        parent::mount();
        $this->restoreCreateFormDraft();

        $certificateId = request()->integer('certificate_id');

        if ($certificateId < 1) {
            return;
        }

        $certificate = ShipCertificate::query()->find($certificateId);

        if (! $certificate instanceof ShipCertificate || $certificate->purchase_request_id !== null) {
            return;
        }

        $creator = Auth::user();

        if (! $creator instanceof User) {
            abort(403);
        }

        $this->certificateId = $certificate->getKey();
        $this->fillForm([
            'title' => 'Perpanjangan Sertifikat Kapal '.$certificate->ship_name,
            'description' => 'Perpanjangan '.$certificate->ship_type.' atas nama '.$certificate->ship_name,
            'needed_at' => now()->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d H:i:s'),
            'purchase_tipe' => 'certificate_renewal',
            'company' => $certificate->company,
            'division' => $creator->employee?->division,
            'requested_by' => $creator->getKey(),
            'user_signature' => $creator->getSignatureDataUrl(),
            'items' => [
                [
                    'item_required_name' => 'Perpanjangan Sertifikat '.$certificate->ship_type,
                    'description' => 'Perpanjangan sertifikat '.$certificate->ship_name,
                    'unit' => 'paket',
                    'unit_price' => $certificate->certificate_cost,
                    'quantity' => 1,
                    'total_cost' => $certificate->certificate_cost,
                ],
            ],
        ]);
    }

    protected function afterCreate(): void
    {
        $this->clearCreateFormDraft();

        if ($this->certificateId !== null) {
            ShipCertificate::query()
                ->whereKey($this->certificateId)
                ->update(['purchase_request_id' => $this->record->getKey()]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = PurchaseRequestForm::mergeAttachmentUploadFields($data);

        return PurchaseRequestForm::normalizeItemReferences($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $creator = Auth::user();

            abort_unless($creator instanceof User, 403);

            $division = $data['division'] ?? $creator->division;
            $company = $data['company'] ?? $creator->company;

            if (! is_string($company) || ! in_array($company, ['lbi', 'lba'], true)) {
                throw ValidationException::withMessages([
                    'data.company' => 'Perusahaan yang dipilih tidak valid.',
                ]);
            }

            $usePerItemAccounts = (bool) ($data['use_per_item_accounts'] ?? false);
            unset($data['use_per_item_accounts']);
            $purchasePlanIds = $data['purchase_plan_ids'] ?? [];
            unset($data['purchase_plan_ids']);

            if ($usePerItemAccounts && ! $creator->canUsePerItemPaymentAccounts()) {
                throw ValidationException::withMessages([
                    'data.use_per_item_accounts' => 'Akun Anda tidak diizinkan menggunakan rekening berbeda untuk setiap item.',
                ]);
            }

            $accountPaymentMode = $usePerItemAccounts ? 'per_item' : 'single';

            app(ValidatePurchaseRequestCommercialBidTabulationSources::class)->handle($data['items'] ?? [], $company);

            if (blank($division)) {
                throw ValidationException::withMessages([
                    'data.title' => 'Akun Anda belum memiliki divisi. Hubungi admin untuk memperbarui data karyawan.',
                ]);
            }

            if (! is_string($division) || ! $creator->canCreatePurchaseRequestsForDivision($division)) {
                throw ValidationException::withMessages([
                    'data.title' => 'Divisi pengajuan tidak valid untuk akun Anda.',
                ]);
            }

            $documentMetadata = app(IssuePurchaseRequestDocument::class)->forCreator($creator, $company, $division);
            $firstApprovalPosition = SignaturePosition::from($documentMetadata['approval_steps'][1]['stage']);
            $firstApprovalStatus = PurchaseRequestStatus::forSignaturePosition($firstApprovalPosition);

            if ($firstApprovalStatus === null) {
                throw ValidationException::withMessages([
                    'data.company' => 'Tahap pertama pada alur persetujuan belum memiliki status yang valid. Hubungi admin.',
                ]);
            }

            foreach (SignaturePosition::allSigningCases() as $position) {
                if ($position !== SignaturePosition::User) {
                    $data[$position->signatureField()] = null;
                }
            }

            $data = [
                ...$data,
                'company' => $company,
                'account_payment_mode' => $accountPaymentMode,
                'approval_flow' => $company === 'lba' ? 'lba' : 'lbi',
                'status' => $firstApprovalStatus,
                ...$documentMetadata,
            ];

            if ($accountPaymentMode === 'single') {
                foreach ($data['items'] ?? [] as $key => $item) {
                    foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                        $data['items'][$key][$field] = null;
                    }
                }
            } else {
                foreach (['pay_to', 'bank_merchant_name', 'account_number'] as $field) {
                    $data[$field] = null;
                }
            }

            $purchasePlanAttachments = app(PreparePurchasePlanAttachments::class)->handle(
                $creator,
                $company,
                $purchasePlanIds,
            );
            $existingAttachments = is_array($data['attachments'] ?? null)
                ? $data['attachments']
                : [];
            $data['attachments'] = array_values(array_unique([
                ...$existingAttachments,
                ...$purchasePlanAttachments,
            ]));

            return parent::handleRecordCreation($data);
        }, attempts: 3);
    }
}
