<?php

namespace App\Filament\Resources\CommercialBidTabulations\Schemas;

use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;

class CommercialBidTabulationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('commercial_bid_tabulation_document')
                    ->hiddenLabel()
                    ->view('filament.infolists.entries.commercial-bid-tabulation-document')
                    ->columnSpanFull(),
            ]);
    }
}
