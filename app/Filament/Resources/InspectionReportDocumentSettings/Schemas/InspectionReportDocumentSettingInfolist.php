<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class InspectionReportDocumentSettingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('company')
                    ->label('Perusahaan'),
                TextEntry::make('division')
                    ->label('Divisi'),
                TextEntry::make('position')
                    ->label('Jabatan'),
                TextEntry::make('number_prefix')
                    ->label('Prefix Nomor'),
                TextEntry::make('next_number')
                    ->label('Nomor Urut Berikutnya'),
                TextEntry::make('sequence_year')
                    ->label('Tahun Sequence'),
            ]);
    }
}
