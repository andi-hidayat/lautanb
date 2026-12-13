<?php

namespace App\Filament\Resources\FreshWaterReports\Pages;

use App\Filament\Resources\FreshWaterReports\FreshWaterReportResource;
use App\Models\FreshWaterReport;
use Filament\Resources\Pages\CreateRecord;
use LogicException;

class CreateFreshWaterReport extends CreateRecord
{
    protected static string $resource = FreshWaterReportResource::class;

    protected function afterCreate(): void
    {
        if (! $this->record instanceof FreshWaterReport) {
            throw new LogicException('The created record is not a fresh water report.');
        }

        if (! is_array($this->data) || ! array_key_exists('consumer_names', $this->data)) {
            throw new LogicException('Consumer input state is missing.');
        }

        $this->record->syncDailyConsumerUsage($this->data['consumer_names']);
    }
}
