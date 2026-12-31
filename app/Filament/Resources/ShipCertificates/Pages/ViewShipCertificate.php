<?php

namespace App\Filament\Resources\ShipCertificates\Pages;

use App\Filament\Resources\ShipCertificates\ShipCertificateResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewShipCertificate extends ViewRecord
{
    protected static string $resource = ShipCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
