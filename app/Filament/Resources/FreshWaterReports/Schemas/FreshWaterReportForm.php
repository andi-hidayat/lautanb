<?php

namespace App\Filament\Resources\FreshWaterReports\Schemas;

use App\Models\FreshWaterReport;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FreshWaterReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('issue_date')
                ->label('Tanggal Terbit Laporan')
                ->readOnly()
                ->dehydrated()
                ->default(fn (?FreshWaterReport $record = null): ?string => $record === null
                    ? now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d H:i:s')
                    : null)
                ->extraAttributes([
                    'wire:ignore' => true,
                ])
                ->extraInputAttributes([
                    'x-data' => "realtimeClock('data.issue_date')",
                ]),

            DatePicker::make('period_start_date')
                ->label('Dari Tanggal')
                ->required()
                ->default(now()->toDateString())
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::synchronizeDays($get, $set)),

            DatePicker::make('period_end_date')
                ->label('Hingga Tanggal')
                ->required()
                ->afterOrEqual('period_start_date')
                ->default(now()->toDateString())
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::synchronizeDays($get, $set)),

            TextInput::make('rob_awal')
                ->label('ROB Awal (L)')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),

            TextInput::make('fw_in')
                ->label('FW IN (L)')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),

            Repeater::make('consumer_names')
                ->label('Nama Pengguna / Kebutuhan')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Pengguna / Kebutuhan')
                        ->required()
                        ->maxLength(255)
                        ->distinct()
                        ->live(onBlur: true)
                        ->afterStateUpdated(
                            fn (Get $get, Set $set) => self::synchronizeDays($get, $set),
                        ),
                    TextInput::make('amount')
                        ->label('Kebutuhan per Pengguna (L)')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(
                            fn (Get $get, Set $set) => self::synchronizeDays($get, $set),
                        ),
                ])
                ->columns(['default' => 1, 'sm' => 2])
                ->grid(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->defaultItems(1)
                ->addActionLabel('+ Tambah Nama')
                ->columnSpanFull()
                ->live()
                ->dehydrated(false)
                ->afterStateHydrated(function (Repeater $component, ?FreshWaterReport $record = null): void {
                    if ($record === null) {
                        return;
                    }

                    $consumers = $record->days
                        ->sortBy('date')
                        ->flatMap(fn ($day) => $day->items)
                        ->filter(fn ($item): bool => filled($item->consumer_name))
                        ->unique(fn ($item): string => mb_strtolower(trim($item->consumer_name)))
                        ->values()
                        ->map(fn ($item): array => [
                            'name' => $item->consumer_name,
                            'amount' => (float) $item->amount,
                        ])
                        ->all();

                    $component->state($consumers);
                })
                ->afterStateUpdated(fn (Get $get, Set $set) => self::synchronizeDays($get, $set)),

            Repeater::make('days')
                ->relationship()
                ->label('Data Harian')
                ->default(fn (Get $get): array => self::buildDays($get))
                ->schema([
                    DatePicker::make('date')
                        ->label('Tanggal')
                        ->required()
                        ->readOnly()
                        ->dehydrated(),

                    TextInput::make('total_usage')
                        ->label('Total Pemakaian Harian (L)')
                        ->numeric()
                        ->readOnly()
                        ->default(0),
                ])
                ->columns(2)
                ->minItems(1)
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->helperText('Tanggal harian dan nama pengguna dibuat otomatis dari rentang tanggal dan daftar nama di atas.')
                ->live()
                ->columnSpanFull(),
        ]);
    }

    /**
     * @return array<int, array{date: string, total_usage: float}>
     */
    protected static function buildDays(Get $get): array
    {
        $startDate = $get('period_start_date');
        $endDate = $get('period_end_date');

        if (! $startDate || ! $endDate || Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            return [];
        }

        $consumers = self::getConsumers($get);

        $totalUsage = $consumers->sum('amount');

        return collect(CarbonPeriod::create($startDate, $endDate))
            ->map(fn (Carbon $date): array => [
                'date' => $date->toDateString(),
                'total_usage' => $totalUsage,
            ])
            ->all();
    }

    protected static function synchronizeDays(Get $get, Set $set): void
    {
        $startDate = $get('/data.period_start_date');
        $endDate = $get('/data.period_end_date');

        if (! $startDate || ! $endDate || Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            return;
        }

        $existingDays = collect($get('/data.days') ?? []);
        $consumers = self::getConsumers($get);

        $days = collect(CarbonPeriod::create($startDate, $endDate))
            ->map(function (Carbon $date) use ($existingDays, $consumers): array {
                $dateString = $date->toDateString();
                $existingDayKey = $existingDays->search(
                    fn (array $day): bool => ($day['date'] ?? null) === $dateString,
                );
                $dayKey = $existingDayKey === false ? Str::uuid()->toString() : $existingDayKey;

                return [$dayKey => [
                    'date' => $dateString,
                    'total_usage' => $consumers->sum('amount'),
                ]];
            })
            ->collapse()
            ->all();

        $set('/data.days', $days);
    }

    /**
     * @return Collection<int, array{name: string, amount: float}>
     */
    protected static function getConsumers(Get $get): Collection
    {
        return collect($get('/data.consumer_names') ?? [])
            ->map(fn (array $consumer): array => [
                'name' => trim((string) ($consumer['name'] ?? '')),
                'amount' => (float) ($consumer['amount'] ?? 0),
            ])
            ->filter(fn (array $consumer): bool => $consumer['name'] !== '')
            ->unique(fn (array $consumer): string => mb_strtolower($consumer['name']))
            ->values();
    }
}
