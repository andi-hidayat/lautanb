<?php

namespace App\Filament\Resources\CommercialBidTabulations\Tables;

use App\Models\CommercialBidTabulation;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CommercialBidTabulationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company')
                    ->badge()
                    ->visible(fn (): bool => (bool) auth()->user()?->isStaff()),
                TextColumn::make('title')
                    ->label('Commercial Bid Tabulation')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('purchasePlanItem.item_name')
                    ->label('Purchase Plan Item')
                    ->searchable(),
                TextColumn::make('selected_supplier')
                    ->label('Selected Supplier')
                    ->state(fn (CommercialBidTabulation $record): ?string => $record->selectedOffer()['supplier_name'] ?? null)
                    ->placeholder('-'),
                TextColumn::make('products')
                    ->label('Products')
                    ->state(fn (CommercialBidTabulation $record): int => count($record->products ?? []))
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
