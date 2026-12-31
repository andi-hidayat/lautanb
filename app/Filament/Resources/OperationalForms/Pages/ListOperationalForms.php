<?php

namespace App\Filament\Resources\OperationalForms\Pages;

use App\Filament\Resources\OperationalForms\OperationalFormResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOperationalForms extends ListRecords
{
    protected static string $resource = OperationalFormResource::class;

    protected function authorizeAccess(): void
    {
        abort(403);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
