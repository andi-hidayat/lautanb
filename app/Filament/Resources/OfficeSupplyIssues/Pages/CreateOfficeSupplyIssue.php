<?php

namespace App\Filament\Resources\OfficeSupplyIssues\Pages;

use App\Filament\Resources\OfficeSupplyIssues\OfficeSupplyIssueResource;
use App\Models\OfficeSupply;
use App\Models\OfficeSupplyIssue;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOfficeSupplyIssue extends CreateRecord
{
    protected static string $resource = OfficeSupplyIssueResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): OfficeSupplyIssue {
            $officeSupply = OfficeSupply::query()
                ->lockForUpdate()
                ->findOrFail($data['office_supply_id']);
            $requestedQuantity = (int) round((float) $data['quantity'] * 100);

            if ($requestedQuantity > $officeSupply->availableQuantityInHundredths()) {
                throw ValidationException::withMessages([
                    'data.quantity' => 'Jumlah pengambilan melebihi sisa stok yang tersedia.',
                ]);
            }

            $issueData = Arr::only($data, [
                'office_supply_id',
                'quantity',
                'reason',
                'user_name',
                'location',
                'company',
            ]);
            $issueData['issued_by'] = Auth::id();

            return OfficeSupplyIssue::query()->create($issueData);
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Pengambilan ATK berhasil dicatat.');
    }
}
