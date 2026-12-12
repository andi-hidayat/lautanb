<?php

namespace App\Filament\Resources\OperationalForms\Pages;

use App\Filament\Resources\OperationalForms\OperationalFormResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOperationalForm extends ViewRecord
{
    protected static string $resource = OperationalFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
