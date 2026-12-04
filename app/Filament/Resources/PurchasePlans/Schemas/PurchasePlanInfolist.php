<?php

namespace App\Filament\Resources\PurchasePlans\Schemas;

use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchasePlanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('order_document')
                    ->hiddenLabel()
                    ->view('filament.infolists.entries.purchase-plan-order-document')
                    ->columnSpanFull(),
                Section::make('Lampiran')
                    ->visible(fn (?PurchasePlan $record): bool => $record !== null && $record->items->contains(
                        fn (PurchasePlanItem $item): bool => $item->imageAttachmentPaths() !== [] || filled($item->pdf_attachments),
                    ))
                    ->collapsed()
                    ->schema([
                        ViewEntry::make('attachments')
                            ->hiddenLabel()
                            ->view('filament.infolists.entries.purchase-plan-attachments')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
