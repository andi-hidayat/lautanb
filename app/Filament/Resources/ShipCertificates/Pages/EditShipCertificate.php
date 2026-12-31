<?php

namespace App\Filament\Resources\ShipCertificates\Pages;

use App\Filament\Resources\ShipCertificates\ShipCertificateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShipCertificate extends EditRecord
{
    protected static string $resource = ShipCertificateResource::class;

    protected function getRedirectUrl(): string
    {
        return ShipCertificateResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
