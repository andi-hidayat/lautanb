<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Data Karyawan Statis (di-copy dari EmployeeSeeder)
        $staticEmployees = [
            [
                'name' => 'Kabal Yudhanegara',
                'email' => 'kabal@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'president_director',
                'division' => 'bod',
            ],
            [
                'name' => 'Niken Laksmita Devi',
                'email' => 'niken@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'commissioner',
                'division' => 'bod',
            ],
            [
                'name' => 'Selvi Rahmawati',
                'email' => 'selvi@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'senior_staff',
                'division' => 'finance',
            ],
            [
                'name' => 'Muhammad Ismail Sholeh',
                'email' => 'sholeh@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'supervisor',
                'division' => 'hr',
            ],
            [
                'name' => 'Putri Selviani',
                'email' => 'putri@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'staff',
                'division' => 'personal_assistant',
            ],
            [
                'name' => 'Tubagus Sururi',
                'email' => 'bagus@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'supervisor',
                'division' => 'accounting',
            ],
            [
                'name' => 'Diana Lexy',
                'email' => 'diana@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'staff',
                'division' => 'accounting',
            ],
            [
                'name' => 'Andi Hidayat',
                'email' => 'andi@gmail.com',
                'company' => 'lbi',
                'role' => 'user',
                'position' => 'staff',
                'division' => 'it',
            ],
            [
                'name' => 'Akmaludin',
                'email' => 'akmal@gmail.com',
                'company' => 'lba',
                'role' => 'user',
                'position' => 'staff',
                'division' => 'operational',
            ],
            [
                'name' => 'Dhya Zabrina',
                'email' => 'dhya@gmail.com',
                'company' => 'lba',
                'role' => 'user',
                'position' => 'staff',
                'division' => 'finance',
            ],
        ];

        foreach ($staticEmployees as $employeeData) {
            $employee = Employee::firstOrCreate(
                ['email' => $employeeData['email']],
                $employeeData,
            );

            $isLbi = $employee->company === 'lbi' || in_array('lbi', $employee->additional_companies ?? [], true);
            $isLba = $employee->company === 'lba' || in_array('lba', $employee->additional_companies ?? [], true);
            $isStaff = in_array($employee->role, ['admin', 'superadmin'], true);

            User::updateOrCreate(
                ['email' => $employeeData['email']],
                [
                    'employee_id' => $employee->id,
                    'password' => 'password',
                    'can_create_pr_lbi' => $isLbi || $isStaff,
                    'can_create_pr_lba' => $isLba || $isStaff,
                    'can_sign_pr_lbi' => $isLbi || $isStaff,
                    'can_sign_pr_lba' => $isLba || $isStaff,
                ],
            );
        }

        // 2. Membuat User untuk Data Dummy jika ada
        for ($i = 1; $i <= 10; $i++) {
            $email = 'emp_'.$i.'@gmail.com';
            $employee = Employee::where('email', $email)->first();

            if ($employee !== null) {
                $isLbi = $employee->company === 'lbi' || in_array('lbi', $employee->additional_companies ?? [], true);
                $isLba = $employee->company === 'lba' || in_array('lba', $employee->additional_companies ?? [], true);
                $isStaff = in_array($employee->role, ['admin', 'superadmin'], true);

                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'employee_id' => $employee->id,
                        'password' => 'password',
                        'can_create_pr_lbi' => $isLbi || $isStaff,
                        'can_create_pr_lba' => $isLba || $isStaff,
                        'can_sign_pr_lbi' => $isLbi || $isStaff,
                        'can_sign_pr_lba' => $isLba || $isStaff,
                    ],
                );
            }
        }
    }
}
