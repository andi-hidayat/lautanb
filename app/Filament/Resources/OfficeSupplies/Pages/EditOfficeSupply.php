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

            $updatedTotal = (int) round(
                ((float) $data['opening_stock'] + (float) $data['purchased_quantity']) * 100,
            );
            $usedQuantity = (int) round((float) $officeSupply->issues()->sum('quantity') * 100);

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
