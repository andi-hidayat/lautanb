<?php

namespace App\Filament\Resources\OfficeSupplies\Pages;

use App\Filament\Resources\OfficeSupplies\OfficeSupplyResource;
use App\Models\OfficeSupply;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOfficeSupply extends CreateRecord
{
    protected static string $resource = OfficeSupplyResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $items = array_values($data['items'] ?? []);

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu barang harus diisi.',
            ]);
        }

        return DB::transaction(function () use ($items): OfficeSupply {
            $officeSupply = null;

            foreach ($items as $item) {
                $officeSupply = OfficeSupply::query()
                    ->lockForUpdate()
                    ->findOrFail($item['office_supply_id']);

                $officeSupply->increment('opening_stock', (int) ($item['opening_stock'] ?? 0));
                $officeSupply->increment('purchased_quantity', (int) ($item['purchased_quantity'] ?? 0));

                $details = array_filter(Arr::only($item, ['unit', 'storage_location', 'notes']), 'filled');

                if ($details !== []) {
                    $officeSupply->update($details);
                }
            }

            return $officeSupply;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected static ?string $title = 'Tambah Barang ATK';
}
