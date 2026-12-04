<?php

namespace App\Filament\Resources\PurchaseRequests\Tables;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

use function Filament\Support\original_request;

class PurchaseRequestsTable
{
    public static function configure(Table $table): Table
    {
        $columns = [
            TextColumn::make('company')
                ->badge()
                ->visible(fn (): bool => (bool) auth()->user()?->isStaff() || count(auth()->user()?->allCompanies() ?? []) > 1),
            TextColumn::make('purchase_request_number')
                ->label('Number')
                ->searchable(),
            TextColumn::make('division')
                ->badge()
                ->searchable(),
            TextColumn::make('title')
                ->searchable(),
            TextColumn::make('total_cost')
                ->label('Total Cost')
                ->numeric()
                ->prefix('Rp ')
                ->sortable(),
            TextColumn::make('status')
                ->badge()
                ->searchable()
                ->tooltip(fn (PurchaseRequest $record): ?string => $record->status === PurchaseRequestStatus::Rejected ? 'Alasan: '.$record->rejection_reason : null),
            TextColumn::make('requestedBy.email')
                ->label('Requested by')
                ->searchable(),
            TextColumn::make('needed_at')
                ->date()
                ->sortable(),
        ];

        $columns = [
            ...$columns,
            TextColumn::make('director_pending_since')
                ->label('Menunggu Sejak')
                ->dateTime('d M Y H:i')
                ->sortable()
                ->visible(fn (): bool => original_request()->routeIs(PurchaseRequestResource::getRouteBaseName().'.overdue')),
            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];

        return $table
            ->columns($columns)
            ->filters([
                SelectFilter::make('company')
                    ->options([
                        'lbi' => 'LBI - PT Lautan Berkah Internasional',
                        'lba' => 'LBA - PT Lautan Berkah Amanah',
                    ])
                    ->visible(fn (): bool => (bool) auth()->user()?->isStaff() || count(auth()->user()?->allCompanies() ?? []) > 1),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (PurchaseRequest $record): bool => ! $record->isFullyApprovedAndSigned()),
            ]);
    }
}
