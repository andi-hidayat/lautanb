<?php

namespace App\Filament\Resources\CommercialBidTabulations\Pages;

use App\Filament\Resources\CommercialBidTabulations\CommercialBidTabulationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCommercialBidTabulations extends ListRecords
{
    protected static string $resource = CommercialBidTabulationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false),
        ];
    }
}
