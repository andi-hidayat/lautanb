<?php

namespace App\Filament\Widgets;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Models\CommercialBidTabulation;
use App\Models\Employee;
use App\Models\PettyCash;
use App\Models\PurchasePlan;
use App\Models\PurchasePlanItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\PurchaseRequestPayment;
use App\Models\Ticket;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DashboardStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();
        $user = auth()->user();
        $company = $user?->isStaff() ? null : $user?->company;

        // Total saldo petty cash per bulan (saldo akhir di bulan ini)
        $pettyCashMonthlyBalance = (float) PettyCash::query()
            ->whereDate('date', '<=', $endOfMonth)
            ->whereDate('date', '>=', $startOfMonth)
            ->orderByDesc('number')
            ->value('balance') ?? 0;

        // Total commercial bid tabulations
        $commercialBidTabulations = CommercialBidTabulation::query();
        $purchasePlans = PurchasePlan::query();
        $purchasePlanItems = PurchasePlanItem::query();
        $purchaseRequests = PurchaseRequest::query();
        $purchaseRequestItems = PurchaseRequestItem::query();

        if ($company !== null) {
            $commercialBidTabulations->where('company', $company);
            $purchasePlans->where('company', $company);
            $purchasePlanItems->whereHas('purchasePlan', fn (Builder $query): Builder => $query->where('company', $company));
            $purchaseRequests->where('company', $company);
            $purchaseRequestItems->whereHas('purchaseRequest', fn (Builder $query): Builder => $query->where('company', $company));
        }

        $totalCommercialBidTabulations = $commercialBidTabulations->count();

        // Total jumlah purchase plan dan nilai total rupiahnya
        $totalPurchasePlans = $purchasePlans->count();
        $totalPurchasePlanValue = (float) $purchasePlanItems->sum('total_cost');

        // Total jumlah purchase request dan total nilai keseluruhan
        $totalPurchaseRequests = $purchaseRequests->count();
        $totalPurchaseRequestValue = (float) $purchaseRequestItems->sum('total_cost');

        $unpaidPurchaseRequests = PurchaseRequestResource::getEloquentQuery()
            ->where('status', PurchaseRequestStatus::Approved->value)
            ->whereDoesntHave('payment');
        $unpaidPurchaseRequestCount = (clone $unpaidPurchaseRequests)->count();
        $unpaidPurchaseRequestValue = (float) (clone $unpaidPurchaseRequests)->sum('total_cost');

        $paidPurchaseRequests = PurchaseRequestResource::getEloquentQuery()
            ->where('status', PurchaseRequestStatus::Approved->value)
            ->whereHas('payment');
        $paidPurchaseRequestCount = (clone $paidPurchaseRequests)->count();
        $paidPurchaseRequestValue = (float) PurchaseRequestPayment::query()
            ->whereIn(
                'purchase_request_id',
                (clone $paidPurchaseRequests)->select('purchase_requests.id'),
            )
            ->sum('amount');

        // Total ticket
        $totalTickets = Ticket::count();

        // Total user
        $totalUsers = User::count();

        // Total employee
        $totalEmployees = Employee::count();

        return [
            Stat::make('Current Petty Cash Balance', 'Rp '.number_format($pettyCashMonthlyBalance, 0, ',', '.'))
                ->description($now->translatedFormat('F Y'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Commercial Bid Tabulation', number_format($totalCommercialBidTabulations, 0, ',', '.'))
                ->description('Total commercial bid tabulations')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info'),

            Stat::make('Total PO / SO', number_format($totalPurchasePlans, 0, ',', '.'))
                ->description('Amount: Rp '.number_format($totalPurchasePlanValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('warning'),

            Stat::make('Total Purchase Request', number_format($totalPurchaseRequests, 0, ',', '.'))
                ->description('Amount: Rp '.number_format($totalPurchaseRequestValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('PERDA Belum Dibayar', number_format($unpaidPurchaseRequestCount, 0, ',', '.'))
                ->description('Total: '.PurchaseRequest::formatRupiah($unpaidPurchaseRequestValue))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($unpaidPurchaseRequestCount > 0 ? 'warning' : 'success')
                ->url(PurchaseRequestResource::getUrl('payment-queue')),

            Stat::make('PERDA Sudah Dibayar', number_format($paidPurchaseRequestCount, 0, ',', '.'))
                ->description('Total: '.PurchaseRequest::formatRupiah($paidPurchaseRequestValue))
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->url(PurchaseRequestResource::getUrl('paid')),

            Stat::make('Total Ticket', number_format($totalTickets, 0, ',', '.'))
                ->description('Total of Ticket')
                ->descriptionIcon('heroicon-m-ticket')
                ->color('danger'),

            Stat::make('Total User', number_format($totalUsers, 0, ',', '.'))
                ->description('Registered User')
                ->descriptionIcon('heroicon-m-users')
                ->color('gray'),

            Stat::make('Total Employee', number_format($totalEmployees, 0, ',', '.'))
                ->description('Total Of Employee')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('gray'),
        ];
    }
}
