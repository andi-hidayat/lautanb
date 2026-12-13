<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreshWaterReportItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(FreshWaterReportDay::class, 'fresh_water_report_day_id');
    }

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(FreshWaterConsumer::class, 'fw_consumer_id');
    }

    protected static function booted(): void
    {
        static::saved(function (FreshWaterReportItem $item): void {
            $item->day?->recalculateTotals();
        });

        static::deleted(function (FreshWaterReportItem $item): void {
            $item->day?->recalculateTotals();
        });
    }
}
