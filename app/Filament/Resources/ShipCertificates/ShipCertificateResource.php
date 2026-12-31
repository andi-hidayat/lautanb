<?php

namespace App\Filament\Resources\ShipCertificates;

use App\Filament\Resources\ShipCertificates\Pages\CreateShipCertificate;
use App\Filament\Resources\ShipCertificates\Pages\EditShipCertificate;
use App\Filament\Resources\ShipCertificates\Pages\ListShipCertificates;
use App\Filament\Resources\ShipCertificates\Pages\ViewShipCertificate;
use App\Filament\Resources\ShipCertificates\Schemas\ShipCertificateForm;
use App\Filament\Resources\ShipCertificates\Schemas\ShipCertificateInfolist;
use App\Filament\Resources\ShipCertificates\Tables\ShipCertificatesTable;
use App\Models\ShipCertificate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShipCertificateResource extends Resource
{
    protected static ?string $model = ShipCertificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Sertifikat Kapal';

    protected static ?string $modelLabel = 'Sertifikat Kapal';

    protected static ?string $pluralModelLabel = 'Sertifikat Kapal';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    public static function getNavigationBadge(): ?string
    {
        $count = ShipCertificate::query()
            ->whereNull('purchase_request_id')
            ->whereDate('expires_at', '<=', today()->addMonth())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Sertifikat yang akan atau sudah kadaluarsa';
    }

    public static function form(Schema $schema): Schema
    {
        return ShipCertificateForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ShipCertificateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShipCertificatesTable::configure($table);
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
            'index' => ListShipCertificates::route('/'),
            'create' => CreateShipCertificate::route('/create'),
            'view' => ViewShipCertificate::route('/{record}'),
            'edit' => EditShipCertificate::route('/{record}/edit'),
        ];
    }
}
