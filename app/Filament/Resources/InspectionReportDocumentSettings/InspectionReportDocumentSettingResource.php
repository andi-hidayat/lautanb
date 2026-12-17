<?php

namespace App\Filament\Resources\InspectionReportDocumentSettings;

use App\Filament\Resources\InspectionReportDocumentSettings\Pages\CreateInspectionReportDocumentSetting;
use App\Filament\Resources\InspectionReportDocumentSettings\Pages\EditInspectionReportDocumentSetting;
use App\Filament\Resources\InspectionReportDocumentSettings\Pages\ListInspectionReportDocumentSettings;
use App\Filament\Resources\InspectionReportDocumentSettings\Pages\ViewInspectionReportDocumentSetting;
use App\Filament\Resources\InspectionReportDocumentSettings\Schemas\InspectionReportDocumentSettingForm;
use App\Filament\Resources\InspectionReportDocumentSettings\Schemas\InspectionReportDocumentSettingInfolist;
use App\Filament\Resources\InspectionReportDocumentSettings\Tables\InspectionReportDocumentSettingsTable;
use App\Models\InspectionReportDocumentSetting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InspectionReportDocumentSettingResource extends Resource
{
    protected static ?string $model = InspectionReportDocumentSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'number_prefix';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Inspection Number Setting';

    protected static ?string $modelLabel = 'Inspection Number Setting';

    protected static ?string $pluralModelLabel = 'Inspection Number Settings';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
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
        return auth()->user()?->company === 'lba' ? 'LBA' : 'LBI';
    }

    public static function form(Schema $schema): Schema
    {
        return InspectionReportDocumentSettingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InspectionReportDocumentSettingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InspectionReportDocumentSettingsTable::configure($table);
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
            'index' => ListInspectionReportDocumentSettings::route('/'),
            'create' => CreateInspectionReportDocumentSetting::route('/create'),
            'view' => ViewInspectionReportDocumentSetting::route('/{record}'),
            'edit' => EditInspectionReportDocumentSetting::route('/{record}/edit'),
        ];
    }
}
