<?php

namespace App\Filament\Resources\ShipCertificates\Schemas;

use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;

class ShipCertificateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('certificate_details')
                    ->hiddenLabel()
                    ->view('filament.infolists.entries.ship-certificate-details')
                    ->columnSpanFull(),
            ]);
    }
}
