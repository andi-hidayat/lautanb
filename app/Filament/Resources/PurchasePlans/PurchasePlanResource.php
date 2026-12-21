<?php

namespace App\Filament\Resources\PurchasePlans;

use App\Filament\Resources\PurchasePlans\Pages\CreatePurchasePlan;
use App\Filament\Resources\PurchasePlans\Pages\EditPurchasePlan;
use App\Filament\Resources\PurchasePlans\Pages\ListPurchasePlans;
use App\Filament\Resources\PurchasePlans\Pages\ViewPurchasePlan;
use App\Filament\Resources\PurchasePlans\Schemas\PurchasePlanForm;
use App\Filament\Resources\PurchasePlans\Schemas\PurchasePlanInfolist;
use App\Filament\Resources\PurchasePlans\Tables\PurchasePlansTable;
use App\Models\PurchasePlan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PurchasePlanResource extends Resource
{
    protected static ?string $model = PurchasePlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return 'Purchase / Service Order';
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return auth()->user()?->company === 'lba' ? 'LBA' : 'LBI';
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->isStaff()
                || $user->employee?->position === 'president_director'
                || $user->allCompanies() !== []);
    }

    /**
     * Restrict users to purchase plans for companies they can access.
     *
     * @return Builder<PurchasePlan>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->isStaff() || $user?->employee?->position === 'president_director') {
            return $query;
        }

        $accessibleCompanies = collect(['lbi', 'lba'])
            ->filter(fn (string $company): bool => $user?->belongsToCompany($company) ?? false)
            ->values()
            ->all();

        return $accessibleCompanies === []
            ? $query->whereRaw('1 = 0')
            : $query->whereIn('company', $accessibleCompanies);
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record)
            && (! ($record instanceof PurchasePlan)
                || $record->approval_status === PurchasePlan::APPROVAL_STATUS_PENDING);
    }

    public static function form(Schema $schema): Schema
    {
        return PurchasePlanForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PurchasePlanInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchasePlansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    protected static ?string $modelLabel = 'Purchase / Service Order';
  
    protected static ?string $pluralModelLabel = 'Purchase / Service Order';

    public static function getPages(): array
    {
        return [
            'index' => ListPurchasePlans::route('/'),
            'create' => CreatePurchasePlan::route('/create'),
            'view' => ViewPurchasePlan::route('/{record}'),
            'edit' => EditPurchasePlan::route('/{record}/edit'),
        ];
    }
}
