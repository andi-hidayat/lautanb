<?php

namespace App\Filament\Resources\OperationalForms\Pages;

use App\Filament\Resources\OperationalForms\OperationalFormResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditOperationalForm extends EditRecord
{
    protected static string $resource = OperationalFormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
