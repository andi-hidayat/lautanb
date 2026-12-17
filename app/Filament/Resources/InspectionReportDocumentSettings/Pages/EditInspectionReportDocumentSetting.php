<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Pages;

use App\Filament\Resources\InspectionReportDocumentSettings\InspectionReportDocumentSettingResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInspectionReportDocumentSetting extends EditRecord
{
    protected static string $resource = InspectionReportDocumentSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
