<?php

namespace App\Filament\Resources\ShipCertificates\Pages;

use App\Filament\Resources\ShipCertificates\ShipCertificateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShipCertificates extends ListRecords
{
    protected static string $resource = ShipCertificateResource::class;

    public function getHeading(): string
    {
        return 'Sertifikat Kapal';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
