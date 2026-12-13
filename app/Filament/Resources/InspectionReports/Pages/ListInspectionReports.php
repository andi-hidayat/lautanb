<?php

namespace App\Filament\Resources\InspectionReports\Pages;

use App\Filament\Resources\InspectionReports\InspectionReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInspectionReports extends ListRecords
{
    protected static string $resource = InspectionReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
