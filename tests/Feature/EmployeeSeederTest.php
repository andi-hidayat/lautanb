<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_seed_can_be_repeated_without_duplicate_employees(): void
    {
        $seeder = new EmployeeSeeder;

        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('employees', 20);
        $this->assertDatabaseHas('employees', [
            'email' => 'selvi@gmail.com',
            'company' => 'lbi',
            'position' => 'senior_staff',
            'division' => 'finance',
        ]);
        $this->assertDatabaseHas('employees', [
            'email' => 'niken@gmail.com',
            'position' => 'commissioner',
            'division' => 'bod',
        ]);
        $this->assertDatabaseHas('employees', [
            'email' => 'sholeh@gmail.com',
            'division' => 'hr',
        ]);
        $this->assertDatabaseHas('employees', [
            'email' => 'akmal@gmail.com',
            'division' => 'operational',
        ]);
    }

    public function test_saving_an_employee_syncs_email_to_its_linked_user(): void
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'email' => 'old-email@example.test',
        ]);

        $employee->update(['email' => 'new-email@example.test']);

        $this->assertSame('new-email@example.test', $user->fresh()->email);
    }

    public function test_saving_an_employee_repairs_a_stale_linked_user_email(): void
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'email' => 'stale-email@example.test',
        ]);

        $employee->update(['name' => 'Updated Employee']);

        $this->assertSame($employee->email, $user->fresh()->email);
    }
}
