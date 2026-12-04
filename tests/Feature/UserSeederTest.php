<?php

namespace Tests\Feature;

use Database\Seeders\EmployeeSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_can_be_repeated_without_duplicate_users(): void
    {
        $employeeSeeder = new EmployeeSeeder;
        $employeeSeeder->run();

        $userSeeder = new UserSeeder;
        $userSeeder->run();
        $userSeeder->run();

        // 10 static employees + 10 dummy employees = 20 users
        $this->assertDatabaseCount('users', 20);

        // LBI user
        $this->assertDatabaseHas('users', [
            'email' => 'kabal@gmail.com',
            'can_create_pr_lbi' => true,
            'can_create_pr_lba' => false,
            'can_sign_pr_lbi' => true,
            'can_sign_pr_lba' => false,
        ]);

        // LBA user
        $this->assertDatabaseHas('users', [
            'email' => 'akmal@gmail.com',
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => true,
            'can_sign_pr_lbi' => false,
            'can_sign_pr_lba' => true,
        ]);

        // LBA finance user
        $this->assertDatabaseHas('users', [
            'email' => 'dhya@gmail.com',
            'can_create_pr_lbi' => false,
            'can_create_pr_lba' => true,
            'can_sign_pr_lbi' => false,
            'can_sign_pr_lba' => true,
        ]);
    }

    public function test_user_seeder_can_run_standalone_and_creates_missing_employees(): void
    {
        $userSeeder = new UserSeeder;
        $userSeeder->run();

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseHas('users', [
            'email' => 'selvi@gmail.com',
            'can_create_pr_lbi' => true,
        ]);
    }
}
