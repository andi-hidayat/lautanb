<?php

namespace App\Filament\Resources\FreshWaterReports\Pages;

use App\Filament\Resources\FreshWaterReports\FreshWaterReportResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFreshWaterReport extends ViewRecord
{
    protected static string $resource = FreshWaterReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
