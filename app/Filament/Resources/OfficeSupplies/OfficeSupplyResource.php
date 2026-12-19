<?php

namespace App\Filament\Resources\OfficeSupplies;

use App\Filament\Resources\OfficeSupplies\Pages\CreateOfficeSupply;
use App\Filament\Resources\OfficeSupplies\Pages\EditOfficeSupply;
use App\Filament\Resources\OfficeSupplies\Pages\ListOfficeSupplies;
use App\Filament\Resources\OfficeSupplies\Schemas\OfficeSupplyForm;
use App\Filament\Resources\OfficeSupplies\Tables\OfficeSuppliesTable;
use App\Models\OfficeSupply;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OfficeSupplyResource extends Resource
{
    protected static ?string $model = OfficeSupply::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'General Affairs';

    protected static ?string $navigationLabel = 'Stok ATK';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return OfficeSupplyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfficeSuppliesTable::configure($table);
    }

    /**
     * @return Builder<OfficeSupply>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withSum('issues', 'quantity');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficeSupplies::route('/'),
            'create' => CreateOfficeSupply::route('/create'),
            'edit' => EditOfficeSupply::route('/{record}/edit'),
        ];
    }
}
