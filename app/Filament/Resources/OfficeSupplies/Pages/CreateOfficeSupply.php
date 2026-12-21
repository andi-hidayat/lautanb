<?php

namespace App\Filament\Resources\OfficeSupplies\Pages;

use App\Filament\Resources\OfficeSupplies\OfficeSupplyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOfficeSupply extends CreateRecord
{
    protected static string $resource = OfficeSupplyResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    protected static ?string $title = 'Tambah Barang ATK';
}
