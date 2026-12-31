<?php

namespace Tests\Feature;

use App\Filament\Resources\InspectionReports\Pages\CreateInspectionReport;
use App\Filament\Resources\InspectionReports\Pages\ViewInspectionReport;
use App\Models\Employee;
use App\Models\InspectionReport;
use App\Models\InspectionReportDocumentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InspectionReportFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_branding_uses_lba_from_the_employee_profile(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lba',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $creator = User::factory()->for($employee)->create();
        InspectionReportDocumentSetting::factory()->create([
            'company' => 'lba',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $this->actingAs($creator);

        Livewire::test(CreateInspectionReport::class)
            ->assertSee('PT LAUTAN BERKAH AMANAH')
            ->assertSee('company-logo.png');
    }

    public function test_creating_a_report_saves_and_displays_its_details(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $creator = User::factory()->for($employee)->create();
        InspectionReportDocumentSetting::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $this->actingAs($creator);

        Livewire::test(CreateInspectionReport::class)
            ->assertSee('Judul Laporan')
            ->assertSee('PT LAUTAN BERKAH INTERNASIONAL')
            ->assertSee('company-logo.png')
            ->assertSee('Pembuat')
            ->assertSee($creator->name)
            ->assertSee('Penandatangan (Atasan)')
            ->assertSee('Atasan belum ditetapkan')
            ->fillForm([
                'title' => 'Pemeriksaan Area Mesin',
                'description' => 'Tekanan normal',
                'attachment' => '<p>Catatan manometer</p>',
                'creator_signature' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAAB',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $report = InspectionReport::query()->sole();

        $this->assertSame('Pemeriksaan Area Mesin', $report->title);
        $this->assertSame('Tekanan normal', $report->description);
        $this->assertSame(
            'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAAB',
            $report->creator_signature,
        );
        $this->assertNull($report->supervisor_signature);

        Livewire::test(ViewInspectionReport::class, ['record' => $report->getRouteKey()])
            ->assertSee('Pemeriksaan Area Mesin')
            ->assertSee('Tekanan normal')
            ->assertSee('Catatan manometer');
    }
}
