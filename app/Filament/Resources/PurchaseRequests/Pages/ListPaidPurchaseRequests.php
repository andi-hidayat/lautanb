<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Enums\PurchaseRequestStatus;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Filament\Resources\PurchaseRequests\Tables\PurchaseRequestsTable;
use App\Models\PurchaseRequest;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListPaidPurchaseRequests extends ListRecords
{
    protected static string $resource = PurchaseRequestResource::class;

    protected static ?string $title = 'PERDA Sudah Dibayar';

    public function table(Table $table): Table
    {
        return PurchaseRequestsTable::configure($table, forPaidArchive: true)
            ->defaultSort('created_at', 'desc');
    }

    /**
     * @return Builder<PurchaseRequest>
     */
    protected function getTableQuery(): Builder
    {
        return PurchaseRequestResource::getEloquentQuery()
            ->where('status', PurchaseRequestStatus::Approved->value)
            ->whereHas('payment')
            ->with(['requestedBy', 'payment.recordedBy.employee']);
    }
}
