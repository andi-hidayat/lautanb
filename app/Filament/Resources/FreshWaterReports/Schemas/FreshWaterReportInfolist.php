<?php

namespace App\Filament\Resources\FreshWaterReports\Schemas;

use App\Models\FreshWaterReport;
use App\Models\FreshWaterReportDay;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FreshWaterReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();
        $consumerNames = $record instanceof FreshWaterReport
            ? $record->days
                ->flatMap(fn (FreshWaterReportDay $day) => $day->items->pluck('consumer_name'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
            : collect();

        $dailyEntries = [
            TextEntry::make('date')
                ->label('Tanggal')
                ->date('d M Y'),
        ];

        foreach ($consumerNames as $index => $consumerName) {
            $dailyEntries[] = TextEntry::make("consumer_{$index}")
                ->label($consumerName)
                ->state(fn (FreshWaterReportDay $record): mixed => $record->items
                    ->firstWhere('consumer_name', $consumerName)
                    ?->amount)
                ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state));
        }

        $dailyEntries[] = TextEntry::make('total_usage')
            ->label('Total')
            ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state));

        return $schema->components([
            Section::make('Ringkasan Laporan Air Tawar')
                ->schema([
                    TextEntry::make('issue_date')
                        ->label('Tanggal Terbit')
                        ->dateTime('d/m/Y H:i:s'),
                    TextEntry::make('period_start_date')
                        ->label('Dari Tanggal')
                        ->date('d M Y'),
                    TextEntry::make('period_end_date')
                        ->label('Hingga Tanggal')
                        ->date('d M Y'),
                    TextEntry::make('rob_awal')
                        ->label('ROB Awal (L)')
                        ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state)),
                    TextEntry::make('fw_in')
                        ->label('FW IN (L)')
                        ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state)),
                    TextEntry::make('total_usage')
                        ->label('Total Pemakaian Periode (L)')
                        ->state(fn (FreshWaterReport $record): float => (float) $record->days->sum('total_usage'))
                        ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state)),
                    TextEntry::make('rob_akhir')
                        ->label('ROB Akhir (L)')
                        ->state(fn (FreshWaterReport $record): float => (float) $record->rob_awal
                            + (float) $record->fw_in
                            - (float) $record->days->sum('total_usage'))
                        ->formatStateUsing(fn (mixed $state): string => self::formatAmount($state)),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('Rekap Pemakaian Harian')
                ->schema([
                    RepeatableEntry::make('days')
                        ->hiddenLabel()
                        ->schema($dailyEntries)
                        ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    protected static function formatAmount(mixed $state): string
    {
        if ($state === null || $state === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $state, 2, '.', ','), '0'), '.');
    }
}
