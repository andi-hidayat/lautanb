<?php

namespace Tests\Feature;

use App\Filament\Resources\FreshWaterReports\Pages\CreateFreshWaterReport;
use App\Filament\Resources\FreshWaterReports\Pages\EditFreshWaterReport;
use App\Filament\Resources\FreshWaterReports\Pages\ViewFreshWaterReport;
use App\Models\FreshWaterReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FreshWaterReportPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_report_generates_each_day_and_duplicates_text_names_for_daily_usage(): void
    {
        $this->travelTo('2026-10-29 10:30:45');
        $this->actingAs(User::factory()->admin()->create());

        $component = Livewire::test(CreateFreshWaterReport::class)
            ->assertSee('Kebutuhan per Pengguna (L)')
            ->assertDontSee('Pemakaian per Pengguna (L)')
            ->fillForm([
                'period_start_date' => '2026-10-29',
                'period_end_date' => '2026-10-30',
                'rob_awal' => 1000,
                'fw_in' => 500,
                'consumer_names' => [
                    ['name' => 'Crew', 'amount' => 100],
                ],
            ]);

        $days = $component->get('data.days');
        $this->assertCount(2, $days);

        $dayKeys = array_keys($days);
        $this->assertSame('2026-10-29', $days[$dayKeys[0]]['date']);
        $this->assertSame('2026-10-30', $days[$dayKeys[1]]['date']);
        $this->assertSame(100.0, (float) $days[$dayKeys[0]]['total_usage']);
        $this->assertSame(100.0, (float) $days[$dayKeys[1]]['total_usage']);

        $component
            ->call('create')
            ->assertHasNoFormErrors();

        $report = FreshWaterReport::query()
            ->with('days.items')
            ->sole();

        $this->assertSame('2026-10-29', $report->period_start_date->toDateString());
        $this->assertSame('2026-10-30', $report->period_end_date->toDateString());
        $this->assertSame(1000.0, (float) $report->rob_awal);
        $this->assertSame(500.0, (float) $report->fw_in);
        $this->assertCount(2, $report->days);

        $firstDay = $report->days->first(
            fn ($day): bool => $day->date->toDateString() === '2026-10-29',
        );
        $secondDay = $report->days->first(
            fn ($day): bool => $day->date->toDateString() === '2026-10-30',
        );

        $this->assertNotNull($firstDay);
        $this->assertNotNull($secondDay);
        $this->assertSame(100.0, (float) $firstDay->total_usage);
        $this->assertSame(100.0, (float) $secondDay->total_usage);
        $this->assertSame('Crew', $firstDay->items->sole()->consumer_name);
        $this->assertSame('Crew', $secondDay->items->sole()->consumer_name);
        $this->assertSame(100.0, (float) $firstDay->items->sole()->amount);
        $this->assertSame(100.0, (float) $secondDay->items->sole()->amount);
        $this->assertNull($firstDay->items->sole()->fw_consumer_id);
    }

    public function test_editing_a_consumer_amount_updates_every_day_in_the_period(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $report = FreshWaterReport::query()->create([
            'issue_date' => '2026-10-29 10:30:45',
            'period_start_date' => '2026-10-29',
            'period_end_date' => '2026-10-30',
            'rob_awal' => 1000,
            'fw_in' => 500,
        ]);

        foreach ([
            ['date' => '2026-10-29', 'amount' => 100],
            ['date' => '2026-10-30', 'amount' => 200],
        ] as $dayData) {
            $day = $report->days()->create(['date' => $dayData['date']]);
            $day->items()->create([
                'consumer_name' => 'Crew',
                'amount' => $dayData['amount'],
            ]);
        }

        $component = Livewire::test(EditFreshWaterReport::class, ['record' => $report->getRouteKey()]);
        $consumerKey = array_key_first($component->get('data.consumer_names'));

        $component
            ->set("data.consumer_names.{$consumerKey}.amount", 150)
            ->call('save')
            ->assertHasNoFormErrors();

        $report->refresh()->load('days.items');

        $this->assertCount(2, $report->days);

        foreach ($report->days as $day) {
            $this->assertSame(150.0, (float) $day->items->sole()->amount);
            $this->assertSame(150.0, (float) $day->total_usage);
        }
    }

    public function test_viewing_a_report_displays_daily_usage_in_a_horizontal_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $report = FreshWaterReport::query()->create([
            'issue_date' => '2026-10-29 10:30:45',
            'period_start_date' => '2026-10-29',
            'period_end_date' => '2026-10-29',
            'rob_awal' => 1000,
            'fw_in' => 500,
        ]);
        $day = $report->days()->create(['date' => '2026-10-29']);
        $day->items()->create([
            'consumer_name' => 'Crew',
            'amount' => 100,
        ]);

        Livewire::test(ViewFreshWaterReport::class, ['record' => $report->getRouteKey()])
            ->assertSee('Ringkasan Laporan Air Tawar')
            ->assertSee('Rekap Pemakaian Harian')
            ->assertSee('Crew')
            ->assertSee('fi-in-repeatable', false)
            ->assertSee('--cols-xl: repeat(4, minmax(0, 1fr))', false)
            ->assertDontSee('fi-in-table-repeatable', false);
    }
}
