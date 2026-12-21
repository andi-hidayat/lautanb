<?php

namespace App\Filament\Resources\OfficeSupplyRequests\Tables;

use App\Models\OfficeSupplyRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class OfficeSupplyRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('officeSupply.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Qty')
                    ->numeric(),
                TextColumn::make('requester.employee.name')
                    ->label('Nama Pemohon')
                    ->searchable(),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(50),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        OfficeSupplyRequest::STATUS_APPROVED => 'Disetujui',
                        OfficeSupplyRequest::STATUS_REJECTED => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        OfficeSupplyRequest::STATUS_APPROVED => 'success',
                        OfficeSupplyRequest::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(function (OfficeSupplyRequest $record): bool {
                        $user = Auth::user();
                
                        return $record->isPending() && $user instanceof User && $user->isStaff();
                    })

                    ->requiresConfirmation()
                    ->action(function (OfficeSupplyRequest $record): void {
                        $reviewer = Auth::user();

                        if (! $reviewer instanceof User) {
                            throw new AuthorizationException('A signed-in user is required to approve requests.');
                        }

                        $record->approve($reviewer);

                        Notification::make()
                            ->success()
                            ->title('Permintaan ATK disetujui.')
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(function (OfficeSupplyRequest $record): bool {
                        $user = Auth::user();
                
                        return $record->isPending() && $user instanceof User && $user->isStaff();
                    })
                    ->requiresConfirmation()
                    ->action(function (OfficeSupplyRequest $record): void {
                        $reviewer = Auth::user();

                        if (! $reviewer instanceof User) {
                            throw new AuthorizationException('A signed-in user is required to reject requests.');
                        }

                        $record->reject($reviewer);

                        Notification::make()
                            ->warning()
                            ->title('Permintaan ATK ditolak.')
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
