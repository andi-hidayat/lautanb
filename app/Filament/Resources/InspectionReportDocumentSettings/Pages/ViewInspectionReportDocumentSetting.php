<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Pages;

use App\Filament\Resources\InspectionReportDocumentSettings\InspectionReportDocumentSettingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInspectionReportDocumentSetting extends ViewRecord
{
    protected static string $resource = InspectionReportDocumentSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
