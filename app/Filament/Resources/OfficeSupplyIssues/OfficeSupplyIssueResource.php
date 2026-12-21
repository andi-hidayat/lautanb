<?php

namespace App\Filament\Resources\OfficeSupplyIssues;

use App\Filament\Resources\OfficeSupplyIssues\Pages\CreateOfficeSupplyIssue;
use App\Filament\Resources\OfficeSupplyIssues\Pages\ListOfficeSupplyIssues;
use App\Filament\Resources\OfficeSupplyIssues\Schemas\OfficeSupplyIssueForm;
use App\Filament\Resources\OfficeSupplyIssues\Tables\OfficeSupplyIssuesTable;
use App\Models\OfficeSupplyIssue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OfficeSupplyIssueResource extends Resource
{
    protected static ?string $model = OfficeSupplyIssue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'General Affairs';

    protected static ?string $navigationLabel = 'Pengambilan ATK';
  
    protected static ?string $modelLabel = 'Pengambilan ATK';
  
    protected static ?string $pluralModelLabel = 'Pengambilan ATK';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return OfficeSupplyIssueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfficeSupplyIssuesTable::configure($table);
    }

    /**
     * @return Builder<OfficeSupplyIssue>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('officeSupply');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficeSupplyIssues::route('/'),
            'create' => CreateOfficeSupplyIssue::route('/create'),
        ];
    }
}
