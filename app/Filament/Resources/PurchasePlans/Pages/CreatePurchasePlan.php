<?php

namespace App\Filament\Resources\PurchasePlans\Pages;

use App\Filament\Resources\Concerns\PersistsCreateFormDraft;
use App\Filament\Resources\PurchasePlans\PurchasePlanResource;
use App\Models\PurchaseRequestDocumentSetting;
use App\Services\PurchasePlans\OrderNumberGenerator;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePurchasePlan extends CreateRecord
{
    use PersistsCreateFormDraft;

    protected static string $resource = PurchasePlanResource::class;

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();
        $this->restoreCreateFormDraft();
    }

    protected function afterCreate(): void
    {
        $this->clearCreateFormDraft();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! auth()->user()?->isStaff()) {
            $data['company'] = auth()->user()?->company;
        }

        $documentType = $data['document_type'] ?? null;
        if (! in_array($documentType, ['purchase_order', 'service_order'], true)) {
            throw ValidationException::withMessages([
                'data.document_type' => 'Pilih jenis order yang valid.',
            ]);
        }

        $company = $data['company'] ?? null;
        if (! in_array($company, ['lbi', 'lba'], true)) {
            throw ValidationException::withMessages([
                'data.company' => 'Pilih perusahaan yang valid.',
            ]);
        }

        $division = null;
        if ($documentType === 'service_order') {
            $division = $data['division'] ?? null;

            if (! is_string($division) || ! array_key_exists($division, PurchaseRequestDocumentSetting::DIVISIONS)) {
                throw ValidationException::withMessages([
                    'data.division' => 'Pilih divisi yang valid untuk Service Order.',
                ]);
            }

            if (! auth()->user()?->isStaff() && ! auth()->user()?->belongsToDivision($division)) {
                throw ValidationException::withMessages([
                    'data.division' => 'Anda tidak diizinkan membuat Service Order untuk divisi tersebut.',
                ]);
            }

            $settingExists = PurchaseRequestDocumentSetting::query()
                ->where('company', $company)
                ->where('division', $division)
                ->exists();

            if (! $settingExists) {
                throw ValidationException::withMessages([
                    'data.division' => 'Document Setting untuk perusahaan dan divisi ini belum tersedia. Hubungi admin.',
                ]);
            }
        } else {
            $division = auth()->user()?->division;

            if (filled($division) && ! array_key_exists($division, PurchaseRequestDocumentSetting::DIVISIONS)) {
                throw ValidationException::withMessages([
                    'data.division' => 'Divisi pada profil pengguna tidak valid.',
                ]);
            }
        }

        $orderDate = CarbonImmutable::now();

        $data['order_date'] = $orderDate->toDateTimeString();
        $data['order_number'] = app(OrderNumberGenerator::class)->reserve(
            $documentType,
            $company,
            $orderDate,
            $division,
        );
        $data['created_by'] = auth()->id();
        unset($data['division']);

        return $data;
    }
}
