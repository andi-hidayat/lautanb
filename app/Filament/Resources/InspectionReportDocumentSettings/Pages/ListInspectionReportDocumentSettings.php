<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Pages;

use App\Filament\Resources\InspectionReportDocumentSettings\InspectionReportDocumentSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInspectionReportDocumentSettings extends ListRecords
{
    protected static string $resource = InspectionReportDocumentSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
