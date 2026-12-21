<?php

namespace App\Filament\Resources\OfficeSupplyRequests\Pages;

use App\Filament\Resources\OfficeSupplyRequests\OfficeSupplyRequestResource;
use App\Models\OfficeSupplyRequest;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateOfficeSupplyRequest extends CreateRecord
{
    protected static string $resource = OfficeSupplyRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $items = array_values($data['items'] ?? []);

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu barang harus diisi.',
            ]);
        }

        $request = null;

        foreach ($items as $item) {
            $request = OfficeSupplyRequest::query()->create([
                ...Arr::only($item, [
                    'office_supply_id',
                    'quantity',
                    'location',
                    'notes',
                ]),
                'user_name' => auth()->user()?->name,
                'requested_by' => auth()->id(),
                'status' => OfficeSupplyRequest::STATUS_PENDING,
            ]);
        }

        return $request;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
