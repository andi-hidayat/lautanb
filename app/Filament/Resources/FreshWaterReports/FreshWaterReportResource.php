<?php

namespace App\Filament\Resources\FreshWaterReports;

use App\Filament\Resources\FreshWaterReports\Pages\CreateFreshWaterReport;
use App\Filament\Resources\FreshWaterReports\Pages\EditFreshWaterReport;
use App\Filament\Resources\FreshWaterReports\Pages\ListFreshWaterReports;
use App\Filament\Resources\FreshWaterReports\Pages\ViewFreshWaterReport;
use App\Filament\Resources\FreshWaterReports\Schemas\FreshWaterReportForm;
use App\Filament\Resources\FreshWaterReports\Schemas\FreshWaterReportInfolist;
use App\Filament\Resources\FreshWaterReports\Tables\FreshWaterReportsTable;
use App\Models\FreshWaterReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FreshWaterReportResource extends Resource
{
    protected static ?string $model = FreshWaterReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Air Tawar';

    protected static ?string $modelLabel = 'Laporan Air Tawar';

    protected static ?string $pluralModelLabel = 'Laporan Air Tawar';

    public static function form(Schema $schema): Schema
    {
        return FreshWaterReportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FreshWaterReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FreshWaterReportsTable::configure($table);
    }

    /**
     * @return Builder<FreshWaterReport>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('days.items')
            ->withCount('days')
            ->withSum('days', 'total_usage');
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
            'index' => ListFreshWaterReports::route('/'),
            'create' => CreateFreshWaterReport::route('/create'),
            'view' => ViewFreshWaterReport::route('/{record}'),
            'edit' => EditFreshWaterReport::route('/{record}/edit'),
        ];
    }
}
