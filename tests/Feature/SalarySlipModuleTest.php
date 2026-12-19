<?php

namespace Tests\Feature;

use App\Filament\Resources\SalarySlips\Pages\CreateSalarySlip;
use App\Filament\Resources\SalarySlips\Pages\ListSalarySlips;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\RelationManagers\SalarySlipsRelationManager;
use App\Models\Employee;
use App\Models\SalarySlip;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SalarySlipModuleTest extends TestCase
{
    use RefreshDatabase;

    private string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = sys_get_temp_dir().'/lautanb-salary-slip-tests-'.getmypid();
        $this->app->useStoragePath($this->testStoragePath);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->testStoragePath);

        parent::tearDown();
    }

    public function test_hr_can_upload_a_salary_slip_for_an_employee_to_download_from_their_profile(): void
    {
        Storage::fake('local');

        $hrEmployee = Employee::factory()->create(['division' => 'hr']);
        $hrUser = User::factory()->for($hrEmployee, 'employee')->create();
        $employee = User::factory()->create();

        $this->actingAs($hrUser);

        Livewire::test(CreateSalarySlip::class)
            ->fillForm([
                'user_id' => $employee->id,
                'pay_period' => '2026-12',
                'file_path' => UploadedFile::fake()->create('december-slip.pdf', 100, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $salarySlip = SalarySlip::query()->sole();

        $this->assertSame($employee->id, $salarySlip->user_id);
        $this->assertSame($hrUser->id, $salarySlip->uploaded_by);
        Storage::disk('local')->assertExists($salarySlip->file_path);

        $this->actingAs($employee);

        Livewire::test(EditUser::class, ['record' => $employee->getRouteKey()])
            ->assertOk();

        Livewire::test(SalarySlipsRelationManager::class, [
            'ownerRecord' => $employee,
            'pageClass' => EditUser::class,
        ])
            ->assertCanSeeTableRecords([$salarySlip])
            ->callTableAction('download', $salarySlip)
            ->assertFileDownloaded('salary-slip-2026-12.pdf');
    }

    public function test_employees_only_see_their_own_salary_slips_on_their_profile(): void
    {
        $employee = User::factory()->create();
        $otherEmployee = User::factory()->create();
        $ownSlip = SalarySlip::factory()->for($employee)->create([
            'pay_period' => '2026-12',
        ]);
        $otherSlip = SalarySlip::factory()->for($otherEmployee)->create([
            'pay_period' => '2026-11',
        ]);

        $this->actingAs($employee);

        Livewire::test(SalarySlipsRelationManager::class, [
            'ownerRecord' => $employee,
            'pageClass' => EditUser::class,
        ])
            ->assertCanSeeTableRecords([$ownSlip])
            ->assertCanNotSeeTableRecords([$otherSlip]);

        $this->assertTrue($employee->can('view', $ownSlip));
        $this->assertFalse($employee->can('view', $otherSlip));
    }

    public function test_a_regular_employee_cannot_access_salary_slip_management(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListSalarySlips::class)
            ->assertForbidden();

        Livewire::test(CreateSalarySlip::class)
            ->assertForbidden();
    }

    public function test_a_non_hr_administrator_cannot_access_salary_slip_management(): void
    {
        $adminEmployee = Employee::factory()->create([
            'role' => 'admin',
            'division' => 'finance',
        ]);
        $admin = User::factory()->for($adminEmployee, 'employee')->create();

        $this->actingAs($admin);

        Livewire::test(ListSalarySlips::class)
            ->assertForbidden();
    }

    public function test_an_hr_user_cannot_create_a_duplicate_slip_for_the_same_employee_and_period(): void
    {
        Storage::fake('local');

        $hrEmployee = Employee::factory()->create(['division' => 'hr']);
        $hrUser = User::factory()->for($hrEmployee, 'employee')->create();
        $employee = User::factory()->create();
        SalarySlip::factory()->for($employee)->create([
            'pay_period' => '2026-12',
        ]);

        $this->actingAs($hrUser);

        Livewire::test(CreateSalarySlip::class)
            ->fillForm([
                'user_id' => $employee->id,
                'pay_period' => '2026-12',
                'file_path' => UploadedFile::fake()->create('duplicate.pdf', 100, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['pay_period']);

        $this->assertDatabaseCount('salary_slips', 1);
    }

    public function test_salary_slip_upload_rejects_non_pdf_files(): void
    {
        Storage::fake('local');

        $hrEmployee = Employee::factory()->create(['division' => 'hr']);
        $hrUser = User::factory()->for($hrEmployee, 'employee')->create();
        $employee = User::factory()->create();

        $this->actingAs($hrUser);

        Livewire::test(CreateSalarySlip::class)
            ->fillForm([
                'user_id' => $employee->id,
                'pay_period' => '2026-12',
                'file_path' => UploadedFile::fake()->create('not-a-slip.txt', 100, 'text/plain'),
            ])
            ->call('create')
            ->assertHasFormErrors(['file_path']);

        $this->assertDatabaseCount('salary_slips', 0);
    }
}
