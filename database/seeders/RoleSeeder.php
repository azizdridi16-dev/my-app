<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'description' => 'Administrator with full system access',
        ]);

        Role::create([
            'name' => 'teacher',
            'display_name' => 'Teacher',
            'description' => 'Teacher can manage courses and grades',
        ]);

        Role::create([
            'name' => 'student',
            'display_name' => 'Student',
            'description' => 'Student can view their courses and grades',
        ]);
    }
}
