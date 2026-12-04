<?php

namespace App\Filament\Resources\PurchaseRequestApprovalWorkflows\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseRequestApprovalWorkflowsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('division')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('approval_steps')
                    ->label('Alur Persetujuan')
                    ->formatStateUsing(function ($state): string {
                        $steps = is_array($state) ? $state : (json_decode((string) $state, true) ?? []);
                        $stages = array_filter(array_column($steps, 'stage'));

                        return count($stages).' Tahap: '.implode(' → ', array_slice($stages, 0, 4)).(count($stages) > 4 ? ' → ...' : '');
                    })
                    ->wrap(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('company')
                    ->options([
                        'lbi' => 'LBI',
                        'lba' => 'LBA',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
