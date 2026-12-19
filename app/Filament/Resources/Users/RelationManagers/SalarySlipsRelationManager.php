<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\SalarySlips\SalarySlipResource;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SalarySlipsRelationManager extends RelationManager
{
    protected static string $relationship = 'salarySlips';

    protected static ?string $title = 'Slip Gaji';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->is($ownerRecord) || $user->canManageSalarySlips())
            && $ownerRecord instanceof User;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('pay_period')
            ->columns([
                TextColumn::make('pay_period')
                    ->label('Periode Gaji')
                    ->sortable(),
            ])
            ->recordActions([
                SalarySlipResource::downloadAction(),
            ])
            ->defaultSort('pay_period', 'desc')
            ->emptyStateHeading('Belum ada slip gaji');
    }
}
