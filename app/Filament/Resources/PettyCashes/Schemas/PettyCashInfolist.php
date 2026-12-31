<?php

namespace App\Filament\Resources\PettyCashes\Schemas;

use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;

class PettyCashInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('petty_cash_form')
                    ->hiddenLabel()
                    ->view('petty-cashes.form-sheet')
                    ->columnSpanFull(),
            ]);
    }
}
