<?php

namespace App\Filament\Resources\FreshWaterReports\Pages;

use App\Filament\Resources\FreshWaterReports\FreshWaterReportResource;
use App\Models\FreshWaterReport;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use LogicException;

class EditFreshWaterReport extends EditRecord
{
    protected static string $resource = FreshWaterReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof FreshWaterReport) {
            throw new LogicException('The saved record is not a fresh water report.');
        }

        if (! is_array($this->data) || ! array_key_exists('consumer_names', $this->data)) {
            throw new LogicException('Consumer input state is missing.');
        }

        $record->syncDailyConsumerUsage($this->data['consumer_names']);
    }
}
