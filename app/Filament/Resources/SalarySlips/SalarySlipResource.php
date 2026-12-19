<?php

namespace App\Filament\Resources\SalarySlips;

use App\Filament\Resources\SalarySlips\Pages\CreateSalarySlip;
use App\Filament\Resources\SalarySlips\Pages\EditSalarySlip;
use App\Filament\Resources\SalarySlips\Pages\ListSalarySlips;
use App\Filament\Resources\SalarySlips\Schemas\SalarySlipForm;
use App\Filament\Resources\SalarySlips\Tables\SalarySlipsTable;
use App\Models\SalarySlip;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SalarySlipResource extends Resource
{
    protected static ?string $model = SalarySlip::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'HR Management';

    protected static ?string $navigationLabel = 'Slip Gaji';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return Auth::user()?->canManageSalarySlips() ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->canManageSalarySlips() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->canManageSalarySlips() ?? false;
    }

    public static function downloadAction(): Action
    {
        return Action::make('download')
            ->label('Unduh')
            ->icon('heroicon-o-arrow-down-tray')
            ->action(function (SalarySlip $record) {
                $viewer = Auth::user();

                if (! $viewer instanceof User) {
                    throw new AuthorizationException('A signed-in user is required to download salary slips.');
                }

                return $record->downloadFor($viewer);
            });
    }

    public static function form(Schema $schema): Schema
    {
        return SalarySlipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SalarySlipsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Load employee details used by the salary slip table.
     *
     * @return Builder<SalarySlip>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user.employee', 'uploader.employee']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSalarySlips::route('/'),
            'create' => CreateSalarySlip::route('/create'),
            'edit' => EditSalarySlip::route('/{record}/edit'),
        ];
    }
}
