<?php

namespace App\Filament\Resources\FreshWaterReports\Pages;

use App\Filament\Resources\FreshWaterReports\FreshWaterReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFreshWaterReports extends ListRecords
{
    protected static string $resource = FreshWaterReportResource::class;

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
