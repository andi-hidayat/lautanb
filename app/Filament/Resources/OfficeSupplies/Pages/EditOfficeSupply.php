<?php

namespace App\Filament\Resources\OfficeSupplies\Pages;

use App\Filament\Resources\OfficeSupplies\OfficeSupplyResource;
use App\Models\OfficeSupply;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditOfficeSupply extends EditRecord
{
    protected static string $resource = OfficeSupplyResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            'items' => [[
                'office_supply_id' => $data['id'],
                'storage_location' => $data['storage_location'],
                'opening_stock' => $data['opening_stock'],
                'purchased_quantity' => $data['purchased_quantity'],
                'unit' => $data['unit'],
                'notes' => $data['notes'],
            ]],
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $itemKey = array_key_first($data['items'] ?? []);
        $item = $data['items'][$itemKey] ?? [];

        return DB::transaction(function () use ($record, $item, $itemKey): OfficeSupply {
            $officeSupply = OfficeSupply::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            $updatedTotal = (int) ($item['opening_stock'] ?? 0) + (int) ($item['purchased_quantity'] ?? 0);
            $usedQuantity = (int) $officeSupply->issues()->sum('quantity');

            if ($updatedTotal < $usedQuantity) {
                throw ValidationException::withMessages([
                    "data.items.{$itemKey}.opening_stock" => 'Total stok tidak boleh kurang dari jumlah yang sudah digunakan.',
                ]);
            }

            $officeSupply->update([
                'opening_stock' => $item['opening_stock'] ?? 0,
                'purchased_quantity' => $item['purchased_quantity'] ?? 0,
                'unit' => $item['unit'],
                'storage_location' => $item['storage_location'],
                'notes' => $item['notes'] ?? null,
            ]);

            return $officeSupply;
        });
    }
}
