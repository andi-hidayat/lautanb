<?php

namespace App\Filament\Resources\CommercialBidTabulations\Pages;

use App\Filament\Resources\CommercialBidTabulations\CommercialBidTabulationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCommercialBidTabulation extends ViewRecord
{
    protected static string $resource = CommercialBidTabulationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
