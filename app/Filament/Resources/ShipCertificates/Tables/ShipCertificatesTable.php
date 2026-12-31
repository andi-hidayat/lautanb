<?php

namespace App\Filament\Resources\ShipCertificates\Tables;

use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\ShipCertificate;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShipCertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ship_name')
                    ->label('Nama Kapal')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ship_type')
                    ->label('Jenis Kapal')
                    ->searchable(),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('certificate_cost')
                    ->label('Biaya Sertifikat')
                    ->money('IDR'),
                TextColumn::make('issued_at')
                    ->label('Terbit')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Kadaluarsa')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn (ShipCertificate $record): string => $record->isExpired()
                        ? 'danger'
                        : ($record->isExpiringSoon() ? 'warning' : 'gray')),
                TextColumn::make('expiration_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (ShipCertificate $record): string => $record->purchase_request_id !== null
                        ? 'Dana diajukan'
                        : ($record->isExpired()
                            ? 'Sudah kadaluarsa'
                            : ($record->isExpiringSoon() ? 'Segera kadaluarsa' : 'Aktif')))
                    ->color(fn (ShipCertificate $record): string => $record->purchase_request_id !== null
                        ? 'success'
                        : ($record->isExpired()
                            ? 'danger'
                            : ($record->isExpiringSoon() ? 'warning' : 'success'))),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('request_funding')
                    ->label('Ajukan Dana')
                    ->icon('heroicon-m-banknotes')
                    ->color('warning')
                    ->visible(fn (ShipCertificate $record): bool => $record->needsFundingRequest())
                    ->url(fn (ShipCertificate $record): string => PurchaseRequestResource::getUrl('create', [
                        'certificate_id' => $record->getKey(),
                    ])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
