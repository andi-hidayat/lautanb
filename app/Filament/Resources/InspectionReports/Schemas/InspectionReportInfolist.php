<?php

namespace App\Filament\Resources\InspectionReports\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class InspectionReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('title')
                    ->label('Judul Laporan'),

                TextEntry::make('description')
                    ->label('Deskripsi'),

                TextEntry::make('attachment')
                    ->label('Lampiran')
                    ->html()
                    ->columnSpanFull(),
            ]);
    }
}
