<?php

namespace App\Filament\Resources\PurchaseRequests;

use App\Filament\Resources\PurchaseRequests\Pages\CreatePurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\EditPurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Pages\ListPurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages\ViewPurchaseRequest;
use App\Filament\Resources\PurchaseRequests\Schemas\PurchaseRequestForm;
use App\Filament\Resources\PurchaseRequests\Schemas\PurchaseRequestInfolist;
use App\Filament\Resources\PurchaseRequests\Tables\PurchaseRequestsTable;
use App\Models\PurchaseRequest;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

use function Filament\Support\original_request;

class PurchaseRequestResource extends Resource
{
    protected static ?string $model = PurchaseRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'PERDA';

    protected static ?string $modelLabel = 'Permintaan Dana';

    protected static ?string $pluralModelLabel = 'Permintaan Dana';

    public static function form(Schema $schema): Schema
    {
        return PurchaseRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PurchaseRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchaseRequestsTable::configure($table);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return 'Purchasing';
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user !== null && collect(['lbi', 'lba'])
            ->contains(fn (string $company): bool => $user->canCreatePurchaseRequestsFor($company));
    }

    /**
     * Staff can review both companies; regular users see only their company's requests.
     *
     * @return Builder<PurchaseRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->isStaff()) {
            return $query;
        }

        $accessibleCompanies = collect(['lbi', 'lba'])
            ->filter(fn (string $company): bool => $user?->canAccessPurchaseRequestsFor($company) ?? false)
            ->values()
            ->all();

        return $accessibleCompanies === []
            ? $query->whereRaw('1 = 0')
            : $query->whereIn('company', $accessibleCompanies);
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record)
            && ! ($record instanceof PurchaseRequest && $record->isFullyApprovedAndSigned());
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
            'index' => ListPurchaseRequests::route('/'),
            'oversla' => Pages\ListOverSlaPurchaseRequests::route('/oversla'),
            'completed' => Pages\ListCompletedPurchaseRequests::route('/completed'),
            'payment-queue' => Pages\ListPurchaseRequestsForPayment::route('/payment-queue'),
            'paid' => Pages\ListPaidPurchaseRequests::route('/paid'),
            'create' => CreatePurchaseRequest::route('/create'),
            'view' => ViewPurchaseRequest::route('/{record}'),
            'edit' => EditPurchaseRequest::route('/{record}/edit'),
        ];
    }

    public static function getNavigationItems(): array
    {
        return [
            ...parent::getNavigationItems(),
            NavigationItem::make('PERDA > 7 hari')
                ->key(static::class.'.oversla')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedClock)
                ->sort(4)
                ->url(static::getUrl('oversla'))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(static::getRouteBaseName().'.oversla')),
            NavigationItem::make('PERDA selesai')
                ->key(static::class.'.completed')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedArchiveBox)
                ->sort(5)
                ->url(static::getUrl('completed'))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(static::getRouteBaseName().'.completed')),
            NavigationItem::make('PERDA untuk Dibayar')
                ->key(static::class.'.payment-queue')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedBanknotes)
                ->sort(6)
                ->url(static::getUrl('payment-queue'))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(static::getRouteBaseName().'.payment-queue')),
            NavigationItem::make('PERDA Sudah Dibayar')
                ->key(static::class.'.paid')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedCheckCircle)
                ->sort(7)
                ->url(static::getUrl('paid'))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(static::getRouteBaseName().'.paid')),
        ];
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return static::getRouteBaseName().'.index';
    }
}
