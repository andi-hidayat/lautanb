<?php

namespace App\Filament\Resources\CommercialBidTabulations;

use App\Filament\Resources\CommercialBidTabulations\Pages\CreateCommercialBidTabulation;
use App\Filament\Resources\CommercialBidTabulations\Pages\EditCommercialBidTabulation;
use App\Filament\Resources\CommercialBidTabulations\Pages\ListCommercialBidTabulations;
use App\Filament\Resources\CommercialBidTabulations\Pages\ViewCommercialBidTabulation;
use App\Filament\Resources\CommercialBidTabulations\Schemas\CommercialBidTabulationForm;
use App\Filament\Resources\CommercialBidTabulations\Schemas\CommercialBidTabulationInfolist;
use App\Filament\Resources\CommercialBidTabulations\Tables\CommercialBidTabulationsTable;
use App\Models\CommercialBidTabulation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CommercialBidTabulationResource extends Resource
{
    protected static ?string $model = CommercialBidTabulation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Commercial Bid Tabulation';

    protected static ?string $modelLabel = 'Commercial Bid Tabulation';

    protected static ?string $pluralModelLabel = 'Commercial Bid Tabulation';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return CommercialBidTabulationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CommercialBidTabulationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommercialBidTabulationsTable::configure($table);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return 'Reports';
    }

    /**
     * Restrict regular users to their company's commercial bid tabulations.
     *
     * @return Builder<CommercialBidTabulation>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->isStaff()) {
            return $query;
        }

        return $query->where('company', $user?->company ?? 'lbi');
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
            'index' => ListCommercialBidTabulations::route('/'),
            'create' => CreateCommercialBidTabulation::route('/create'),
            'view' => ViewCommercialBidTabulation::route('/{record}'),
            'edit' => EditCommercialBidTabulation::route('/{record}/edit'),
        ];
    }
}
