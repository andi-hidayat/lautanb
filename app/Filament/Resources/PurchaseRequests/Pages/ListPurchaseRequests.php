<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Enums\PurchaseRequestStatus;
use App\Enums\SignaturePosition;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\PurchaseRequestDocumentSetting;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListPurchaseRequests extends ListRecords
{
    protected static string $resource = PurchaseRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false),
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = PurchaseRequestResource::getEloquentQuery()
            ->whereNotIn('status', [
                PurchaseRequestStatus::Approved->value,
                PurchaseRequestStatus::Rejected->value,
            ]);

        $user = Auth::user();

        if ($user instanceof User
            && ! $user->isStaff()
            && PurchaseRequestDocumentSetting::approvalPositionsForUser($user) === []) {
            $query->where('requested_by', $user->getKey());
        }

        return $query;
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $user = Auth::user();
        $query = $this->getTableQuery();

        $tabs = [
            'all' => Tab::make('Semua')
                ->badge((clone $query)->count()),
        ];

        if ($user) {
            $myActionStatuses = $this->myActionStatuses($user);
            $actionCompanies = collect(['lbi', 'lba'])
                ->filter(fn (string $company): bool => $user->canSignPurchaseRequestsFor($company))
                ->values()
                ->all();

            $tabs['my_actions'] = Tab::make('Perlu Tindakan Saya')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->whereIn('company', $actionCompanies)
                    ->whereIn('status', $myActionStatuses))
                ->badge(fn (): int => PurchaseRequestResource::getEloquentQuery()
                    ->whereIn('company', $actionCompanies)
                    ->whereIn('status', $myActionStatuses)
                    ->count())
                ->badgeColor('warning');
        }

        return $tabs;
    }

    /**
     * @return array<int, string>
     */
    private function myActionStatuses(User $user): array
    {
        if ($user->isStaff()) {
            return array_map(
                fn (PurchaseRequestStatus $status): string => $status->value,
                PurchaseRequestStatus::approvalStatuses(),
            );
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (SignaturePosition $position): ?string => PurchaseRequestStatus::forSignaturePosition($position)?->value,
            PurchaseRequestDocumentSetting::approvalPositionsForUser($user),
        ))));
    }
}
