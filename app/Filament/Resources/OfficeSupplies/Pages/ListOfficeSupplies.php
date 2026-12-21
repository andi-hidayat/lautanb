<?php

namespace App\Filament\Resources\OfficeSupplies\Pages;

use App\Filament\Resources\OfficeSupplies\OfficeSupplyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficeSupplies extends ListRecords
{
    protected static string $resource = OfficeSupplyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
             ->label('Tambah Barang ATK'),
        ];
    }
    protected static ?string $title = 'List ATK';
}
