<?php

namespace App\Filament\Resources\OperationalForms;

use App\Filament\Resources\OperationalForms\Pages\CreateOperationalForm;
use App\Filament\Resources\OperationalForms\Pages\EditOperationalForm;
use App\Filament\Resources\OperationalForms\Pages\ListOperationalForms;
use App\Filament\Resources\OperationalForms\Pages\ViewOperationalForm;
use App\Filament\Resources\OperationalForms\Schemas\OperationalFormForm;
use App\Filament\Resources\OperationalForms\Schemas\OperationalFormInfolist;
use App\Filament\Resources\OperationalForms\Tables\OperationalFormsTable;
use App\Models\OperationalForm;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OperationalFormResource extends Resource
{
    protected static ?string $model = OperationalForm::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return 'Reports';
    }

    public static function form(Schema $schema): Schema
    {
        return OperationalFormForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OperationalFormInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperationalFormsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperationalForms::route('/'),
            'create' => CreateOperationalForm::route('/create'),
            'view' => ViewOperationalForm::route('/{record}'),
            'edit' => EditOperationalForm::route('/{record}/edit'),
        ];
    }
}
