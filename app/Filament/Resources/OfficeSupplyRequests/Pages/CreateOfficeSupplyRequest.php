<?php

namespace App\Filament\Resources\OfficeSupplyRequests\Pages;

use App\Filament\Resources\OfficeSupplyRequests\OfficeSupplyRequestResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOfficeSupplyRequest extends CreateRecord
{
    protected static string $resource = OfficeSupplyRequestResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['requested_by'] = auth()->id();
        $data['status'] = 'pending';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
