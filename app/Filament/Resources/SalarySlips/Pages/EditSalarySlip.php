<?php

namespace App\Filament\Resources\SalarySlips\Pages;

use App\Filament\Resources\SalarySlips\SalarySlipResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditSalarySlip extends EditRecord
{
    protected static string $resource = SalarySlipResource::class;

    protected ?string $previousFilePath = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->previousFilePath = $this->getRecord()->file_path;

        return $data;
    }

    protected function afterSave(): void
    {
        $currentFilePath = $this->getRecord()->file_path;

        if (filled($this->previousFilePath) && $this->previousFilePath !== $currentFilePath) {
            Storage::disk('local')->delete($this->previousFilePath);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
