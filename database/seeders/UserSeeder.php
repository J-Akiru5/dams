<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin account
        $admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@dams.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('admin');

        // Staff accounts
        $staff1 = User::create([
            'name' => 'Staff User',
            'email' => 'staff@dams.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $staff1->assignRole('staff');

        $staff2 = User::create([
            'name' => 'Maria Santos',
            'email' => 'maria@dams.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $staff2->assignRole('staff');
    }
}
