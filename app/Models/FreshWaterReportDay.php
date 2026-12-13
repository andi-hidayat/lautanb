<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreshWaterReportDay extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_usage' => 'decimal:2',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(FreshWaterReport::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FreshWaterReportItem::class, 'fresh_water_report_day_id');
    }

    public function recalculateTotals(): void
    {
        $total = (float) $this->items()->sum('amount');

        $this->updateQuietly(['total_usage' => $total]);
    }
}
