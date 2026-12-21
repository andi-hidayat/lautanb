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

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): OfficeSupply {
            $officeSupply = OfficeSupply::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            $updatedTotal = (int) $data['opening_stock'] + (int) $data['purchased_quantity'];
            $usedQuantity = (int) $officeSupply->issues()->sum('quantity');

            if ($updatedTotal < $usedQuantity) {
                throw ValidationException::withMessages([
                    'data.opening_stock' => 'Total stok tidak boleh kurang dari jumlah yang sudah digunakan.',
                ]);
            }

            $officeSupply->update($data);

            return $officeSupply;
        });
    }
}
