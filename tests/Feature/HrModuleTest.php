<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OfficeLocation;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_profile_fields_persist_and_cast(): void
    {
        $officeLocation = OfficeLocation::query()->create([
            'name' => 'Bekasi',
            'latitude' => -6.23456789,
            'longitude' => 106.98765432,
        ]);

        $employee = Employee::factory()->create([
            'nik' => '1234567890123456',
            'birth_date' => '1990-01-01',
            'basic_salary' => 5000000,
            'status' => 'Aktif',
            'office_location_id' => $officeLocation->id,
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'nik' => '1234567890123456',
            'status' => 'Aktif',
            'office_location_id' => $officeLocation->id,
        ]);
        $this->assertSame('1990-01-01', $employee->birth_date->toDateString());
        $this->assertTrue($employee->officeLocation->is($officeLocation));
    }

    public function test_payroll_records_link_to_users(): void
    {
        $user = User::factory()->create();

        $payroll = Payroll::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-12',
        ]);

        $this->assertSame($payroll->id, $user->payrolls()->first()?->id);
        $this->assertDatabaseHas('payrolls', [
            'id' => $payroll->id,
            'user_id' => $user->id,
            'period' => '2026-12',
        ]);
    }

    public function test_leave_request_statuses_and_dates_are_cast(): void
    {
        $leaveRequest = LeaveRequest::factory()->create([
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
        ]);

        $leaveRequest->update(['final_status' => 'approved']);

        $this->assertSame('2026-12-01', $leaveRequest->start_date->toDateString());
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'final_status' => 'approved',
        ]);
    }

    public function test_leave_balance_prorates_available_leave_after_three_months(): void
    {
        $this->travelTo('2026-12-20 00:00:00');

        $leaveBalance = LeaveBalance::query()->create([
            'email' => 'karyawan@example.test',
            'name' => 'Karyawan',
            'join_date' => '2026-08-20',
            'remaining_current_leave' => 12,
        ]);

        $this->assertTrue($leaveBalance->is_eligible_prorate);
        $this->assertSame(4, $leaveBalance->available_prorated_current_leave);
    }
}
