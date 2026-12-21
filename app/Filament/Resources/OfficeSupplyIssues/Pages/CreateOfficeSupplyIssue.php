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
        $items = array_values($data['items'] ?? []);

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu barang harus diisi.',
            ]);
        }

        return DB::transaction(function () use ($items): OfficeSupplyIssue {
            $issue = null;

            foreach ($items as $index => $item) {
                $officeSupply = OfficeSupply::query()
                    ->lockForUpdate()
                    ->findOrFail($item['office_supply_id']);
                $requestedQuantity = (int) $item['quantity'];

                if ($requestedQuantity > $officeSupply->availableQuantity()) {
                    throw ValidationException::withMessages([
                        "data.items.{$index}.quantity" => 'Jumlah pengambilan melebihi sisa stok yang tersedia.',
                    ]);
                }

                $issueData = Arr::only($item, [
                    'office_supply_id',
                    'quantity',
                    'reason',
                    'location',
                    'company',
                ]);
                $issueData['user_name'] = Auth::user()?->name;
                $issueData['issued_by'] = Auth::id();

                $issue = OfficeSupplyIssue::query()->create($issueData);
            }

            return $issue;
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
