<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use App\Models\User;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListOverduePurchaseRequests extends ListRecords
{
    protected static string $resource = PurchaseRequestResource::class;

    protected static ?string $title = 'Menunggu Tanda Tangan Direksi > 7 Hari';

    /**
     * @return Builder<PurchaseRequest>
     */
    protected function getTableQuery(): Builder
    {
        $pendingSinceExpression = $this->pendingSinceExpression();
        $cutoff = now()->subDays(7)->toDateTimeString();

        return PurchaseRequestResource::getEloquentQuery()
            ->where(function (Builder $query): void {
                $query
                    ->where(fn (Builder $query): Builder => $query
                        ->where('company', 'lbi')
                        ->where('status', PurchaseRequestStatus::PresidentDirectorLbi->value))
                    ->orWhere(fn (Builder $query): Builder => $query
                        ->where('company', 'lba')
                        ->where('status', PurchaseRequestStatus::PresidentDirectorLba->value));
            })
            ->whereRaw($pendingSinceExpression.' < ?', [$cutoff])
            ->select('purchase_requests.*')
            ->selectRaw($pendingSinceExpression.' as director_pending_since')
            ->orderBy('director_pending_since');
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $query = $this->getTableQuery();
        $tabs = [
            'all' => Tab::make('Semua Perusahaan')
                ->badge((clone $query)->count()),
        ];

        if ($this->canViewBothCompanies(Auth::user())) {
            foreach (['lbi', 'lba'] as $company) {
                $tabs[$company] = Tab::make(strtoupper($company))
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('company', $company))
                    ->badge((clone $query)->where('company', $company)->count());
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

    private function pendingSinceExpression(): string
    {
        return <<<'SQL'
            COALESCE(
                (
                    SELECT MAX(approval_histories.acted_at)
                    FROM purchase_request_approval_histories AS approval_histories
                    WHERE approval_histories.purchase_request_id = purchase_requests.id
                        AND approval_histories.round = purchase_requests.approval_round
                        AND approval_histories.action = 'approved'
                ),
                purchase_requests.created_at
            )
            SQL;
    }
}
