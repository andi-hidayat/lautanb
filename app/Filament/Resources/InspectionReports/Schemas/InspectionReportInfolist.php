<?php

namespace App\Filament\Resources\InspectionReports\Schemas;

use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;

class InspectionReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('inspection_report_details')
                    ->hiddenLabel()
                    ->view('filament.infolists.entries.inspection-report-details')
                    ->columnSpanFull(),
            ]);
    }
}
