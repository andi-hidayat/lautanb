<?php

namespace App\Filament\Resources\CommercialBidTabulations\Pages;

use App\Filament\Resources\CommercialBidTabulations\CommercialBidTabulationResource;
use App\Filament\Resources\CommercialBidTabulations\Schemas\CommercialBidTabulationForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCommercialBidTabulation extends EditRecord
{
    protected static string $resource = CommercialBidTabulationResource::class;

    protected function getRedirectUrl(): string
    {
        return CommercialBidTabulationResource::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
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

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
