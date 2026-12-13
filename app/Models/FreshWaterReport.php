<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class FreshWaterReport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issue_date' => 'datetime',
            'period_start_date' => 'date',
            'period_end_date' => 'date',
            'rob_awal' => 'decimal:2',
            'fw_in' => 'decimal:2',
        ];
    }

    public function days(): HasMany
    {
        return $this->hasMany(FreshWaterReportDay::class);
    }

    /**
     * @param  array<int, array{name: string, amount: int|float|string}>  $consumers
     */
    public function syncDailyConsumerUsage(array $consumers): void
    {
        $consumers = collect($consumers)
            ->map(fn (array $consumer): array => [
                'name' => trim($consumer['name']),
                'amount' => (float) $consumer['amount'],
            ])
            ->filter(fn (array $consumer): bool => $consumer['name'] !== '')
            ->unique(fn (array $consumer): string => mb_strtolower($consumer['name']))
            ->values();

        $consumerNames = $consumers->pluck('name')->all();
        $now = now();

        DB::transaction(function () use ($consumers, $consumerNames, $now): void {
            foreach ($this->days()->get() as $day) {
                $items = $consumers
                    ->map(fn (array $consumer): array => [
                        'fresh_water_report_day_id' => $day->getKey(),
                        'fw_consumer_id' => null,
                        'consumer_name' => $consumer['name'],
                        'amount' => $consumer['amount'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                    ->all();

                if ($items !== []) {
                    FreshWaterReportItem::query()->upsert(
                        $items,
                        ['fresh_water_report_day_id', 'consumer_name'],
                        ['fw_consumer_id', 'amount', 'updated_at'],
                    );
                }

                if ($consumerNames === []) {
                    $day->items()->delete();
                } else {
                    $day->items()->whereNotIn('consumer_name', $consumerNames)->delete();
                }

                $day->recalculateTotals();
            }
        });
    }
}
