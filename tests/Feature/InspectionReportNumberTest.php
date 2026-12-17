<?php

namespace Tests\Feature;

use App\Filament\Resources\InspectionReports\Pages\CreateInspectionReport;
use App\Models\Employee;
use App\Models\InspectionReport;
use App\Models\InspectionReportDocumentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InspectionReportNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_number_uses_and_increments_the_creator_position_and_division_setting(): void
    {
        $this->travelTo('2026-12-16 10:00:00');

        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $creator = User::factory()->for($employee)->create();
        $setting = InspectionReportDocumentSetting::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
            'number_prefix' => 'INS/LBI/FIN/STAFF',
            'next_number' => 8,
            'sequence_year' => 2026,
        ]);
        $otherPositionSetting = InspectionReportDocumentSetting::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'manager',
            'number_prefix' => 'INS/LBI/FIN/MANAGER',
            'next_number' => 41,
            'sequence_year' => 2026,
        ]);
        $this->actingAs($creator);

        Livewire::test(CreateInspectionReport::class)
            ->assertSee('008/INS/LBI/FIN/STAFF/XII/26')
            ->fillForm([
                'title' => 'Pemeriksaan Area Mesin',
                'description' => 'Tekanan normal',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $report = InspectionReport::query()->sole();

        $this->assertSame('008/INS/LBI/FIN/STAFF/XII/26', $report->inspection_number);
        $this->assertSame(9, $setting->fresh()->next_number);
        $this->assertSame(41, $otherPositionSetting->fresh()->next_number);
    }

    public function test_report_creation_fails_when_the_creator_has_no_matching_number_setting(): void
    {
        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
        ]);
        $creator = User::factory()->for($employee)->create();
        $this->actingAs($creator);

        Livewire::test(CreateInspectionReport::class)
            ->fillForm([
                'title' => 'Pemeriksaan Area Mesin',
                'description' => 'Tekanan normal',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'inspection_number' => 'Pengaturan nomor inspeksi untuk jabatan dan divisi Anda belum tersedia. Hubungi admin.',
            ]);

        $this->assertDatabaseCount('inspection_reports', 0);
    }

    public function test_switching_company_and_division_uses_the_matching_number_setting(): void
    {
        $this->travelTo('2026-12-16 10:00:00');

        $employee = Employee::factory()->create([
            'company' => 'lbi',
            'additional_companies' => ['lba'],
            'division' => 'finance',
            'additional_divisions' => ['operational'],
            'position' => 'staff',
        ]);
        $creator = User::factory()->for($employee)->create();
        $primarySetting = InspectionReportDocumentSetting::factory()->create([
            'company' => 'lbi',
            'division' => 'finance',
            'position' => 'staff',
            'number_prefix' => 'INS/LBI/FIN/STAFF',
            'sequence_year' => 2026,
        ]);
        $selectedSetting = InspectionReportDocumentSetting::factory()->create([
            'company' => 'lba',
            'division' => 'operational',
            'position' => 'staff',
            'number_prefix' => 'INS/LBA/OPS/STAFF',
            'next_number' => 12,
            'sequence_year' => 2026,
        ]);
        $this->actingAs($creator);

        Livewire::test(CreateInspectionReport::class)
            ->set('data.company', 'lba')
            ->assertSet('data.division', 'operational')
            ->assertSet('data.inspection_number', '012/INS/LBA/OPS/STAFF/XII/26')
            ->fillForm([
                'company' => 'lba',
                'division' => 'operational',
                'title' => 'Pemeriksaan Area Operasional',
                'description' => 'Pemeriksaan selesai',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $report = InspectionReport::query()->sole();

        $this->assertSame('012/INS/LBA/OPS/STAFF/XII/26', $report->inspection_number);
        $this->assertSame(13, $selectedSetting->fresh()->next_number);
        $this->assertSame(1, $primarySetting->fresh()->next_number);
    }

    public function test_report_creation_rejects_a_company_or_division_the_creator_does_not_belong_to(): void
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
            ->fillForm([
                'company' => 'lba',
                'division' => 'finance',
                'title' => 'Pemeriksaan Area Mesin',
                'description' => 'Tekanan normal',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'inspection_number' => 'Perusahaan, divisi, atau jabatan yang dipilih tidak sesuai dengan data inputer.',
            ]);

        $this->assertDatabaseCount('inspection_reports', 0);
    }
}
