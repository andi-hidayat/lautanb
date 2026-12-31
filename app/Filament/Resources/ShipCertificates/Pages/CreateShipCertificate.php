<?php

namespace App\Filament\Resources\ShipCertificates\Pages;

use App\Filament\Resources\ShipCertificates\ShipCertificateResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateShipCertificate extends CreateRecord
{
    protected static string $resource = ShipCertificateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();

        return $data;
    }
}
