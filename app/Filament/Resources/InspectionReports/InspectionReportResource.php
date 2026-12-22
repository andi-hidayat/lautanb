<?php

namespace App\Filament\Resources\InspectionReports;

use App\Filament\Resources\InspectionReports\Pages\CreateInspectionReport;
use App\Filament\Resources\InspectionReports\Pages\EditInspectionReport;
use App\Filament\Resources\InspectionReports\Pages\ListInspectionReports;
use App\Filament\Resources\InspectionReports\Pages\ViewInspectionReport;
use App\Filament\Resources\InspectionReports\Schemas\InspectionReportForm;
use App\Filament\Resources\InspectionReports\Schemas\InspectionReportInfolist;
use App\Filament\Resources\InspectionReports\Tables\InspectionReportsTable;
use App\Models\InspectionReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InspectionReportResource extends Resource
{
    protected static ?string $model = InspectionReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return 'Reports';
    }

    public static function form(Schema $schema): Schema
    {
        return InspectionReportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InspectionReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InspectionReportsTable::configure($table);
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
            'index' => ListInspectionReports::route('/'),
            'create' => CreateInspectionReport::route('/create'),
            'view' => ViewInspectionReport::route('/{record}'),
            'edit' => EditInspectionReport::route('/{record}/edit'),
        ];
    }
}
