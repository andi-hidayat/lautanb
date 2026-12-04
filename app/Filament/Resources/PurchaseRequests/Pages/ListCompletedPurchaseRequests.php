<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use App\Models\User;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListCompletedPurchaseRequests extends ListRecords
{
    protected static string $resource = PurchaseRequestResource::class;

    protected static ?string $title = 'Arsip Permintaan Disetujui / Ditolak';

    public function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile(false)
            ->extraAttributes(['class' => 'purchase-request-archive-table']);
    }

    /**
     * @return Builder<PurchaseRequest>
     */
    protected function getTableQuery(): Builder
    {
        return PurchaseRequestResource::getEloquentQuery()
            ->whereIn('status', [
                PurchaseRequestStatus::Approved->value,
                PurchaseRequestStatus::Rejected->value,
            ]);
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $query = $this->getTableQuery();
        $tabs = [
            'all' => Tab::make('Semua Arsip')
                ->badge((clone $query)->count()),
            'approved' => Tab::make('Disetujui')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseRequestStatus::Approved->value))
                ->badge((clone $query)->where('status', PurchaseRequestStatus::Approved->value)->count())
                ->badgeColor('success'),
            'rejected' => Tab::make('Ditolak / Perlu Revisi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseRequestStatus::Rejected->value))
                ->badge((clone $query)->where('status', PurchaseRequestStatus::Rejected->value)->count())
                ->badgeColor('danger'),
        ];

        if ($this->canViewBothCompanies(Auth::user())) {
            foreach (['lbi', 'lba'] as $company) {
                foreach ([
                    'approved' => PurchaseRequestStatus::Approved,
                    'rejected' => PurchaseRequestStatus::Rejected,
                ] as $status => $statusEnum) {
                    $tabs[$company.'_'.$status] = Tab::make(strtoupper($company).' · '.$statusEnum->getLabel())
                        ->modifyQueryUsing(fn (Builder $query): Builder => $query
                            ->where('company', $company)
                            ->where('status', $statusEnum->value))
                        ->badge((clone $query)
                            ->where('company', $company)
                            ->where('status', $statusEnum->value)
                            ->count())
                        ->badgeColor($statusEnum === PurchaseRequestStatus::Approved ? 'success' : 'danger');
                }
            }
        }

        return $tabs;
    }

    private function canViewBothCompanies(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return $user->isStaff()
            || ($user->canAccessPurchaseRequestsFor('lbi') && $user->canAccessPurchaseRequestsFor('lba'));
    }
}
