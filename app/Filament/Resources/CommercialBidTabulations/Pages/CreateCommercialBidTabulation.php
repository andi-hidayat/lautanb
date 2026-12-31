<?php

namespace App\Filament\Resources\CommercialBidTabulations\Pages;

use App\Filament\Resources\CommercialBidTabulations\CommercialBidTabulationResource;
use App\Filament\Resources\CommercialBidTabulations\Schemas\CommercialBidTabulationForm;
use Filament\Resources\Pages\CreateRecord;

class CreateCommercialBidTabulation extends CreateRecord
{
    protected static string $resource = CommercialBidTabulationResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! auth()->user()?->isStaff()) {
            $data['company'] = auth()->user()?->company;
        }

        $providedProducts = $data['products'] ?? null;
        $supplierAttachments = $data['supplier_attachments'] ?? [];

        if (! is_array($providedProducts) || $providedProducts === []) {
            $data['products'] = CommercialBidTabulationForm::buildProducts(
                $data['suppliers'] ?? [],
                $data['items'] ?? [],
            );
        }
        $data['products'] = CommercialBidTabulationForm::applySupplierAttachments(
            $data['products'],
            $supplierAttachments,
        );
        unset($data['suppliers'], $data['items'], $data['supplier_attachments']);

        return $data;
    }
}
