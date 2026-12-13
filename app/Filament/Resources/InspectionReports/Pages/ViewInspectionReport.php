<?php

namespace App\Filament\Resources\InspectionReports\Pages;

use App\Filament\Resources\InspectionReports\InspectionReportResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInspectionReport extends ViewRecord
{
    protected static string $resource = InspectionReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
