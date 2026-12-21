<?php

namespace App\Filament\Resources\OfficeSupplyRequests;

use App\Filament\Resources\OfficeSupplyRequests\Pages\CreateOfficeSupplyRequest;
use App\Filament\Resources\OfficeSupplyRequests\Pages\ListOfficeSupplyRequests;
use App\Filament\Resources\OfficeSupplyRequests\Schemas\OfficeSupplyRequestForm;
use App\Filament\Resources\OfficeSupplyRequests\Tables\OfficeSupplyRequestsTable;
use App\Models\OfficeSupplyRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OfficeSupplyRequestResource extends Resource
{
    protected static ?string $model = OfficeSupplyRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'General Affairs';

    protected static ?string $modelLabel = 'Permintaan ATK';
  
    protected static ?string $pluralModelLabel = 'Permintaan ATK';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user() !== null;
    }

    public static function canCreate(): bool
    {
        return auth()->user() !== null;
    }

    public static function form(Schema $schema): Schema
    {
        return OfficeSupplyRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfficeSupplyRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Staff can review every request; other employees only see their own.
     *
     * @return Builder<OfficeSupplyRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['officeSupply', 'requester.employee']);
        $user = auth()->user();

        if ($user?->isStaff()) {
            return $query;
        }

        return $query->where('requested_by', $user?->getAuthIdentifier());
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficeSupplyRequests::route('/'),
            'create' => CreateOfficeSupplyRequest::route('/create'),
        ];
    }
}
