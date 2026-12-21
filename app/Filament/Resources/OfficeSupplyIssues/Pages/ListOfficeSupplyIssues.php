<?php

namespace App\Filament\Resources\OfficeSupplyIssues\Pages;

use App\Filament\Resources\OfficeSupplyIssues\OfficeSupplyIssueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficeSupplyIssues extends ListRecords
{
    protected static string $resource = OfficeSupplyIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Pengambilan ATK'),
        ];
    }

    protected static ?string $title = 'Pengambilan ATK';
}
