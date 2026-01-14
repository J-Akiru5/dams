<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AssignRolesSeeder extends Seeder
{
    /**
     * Assign roles to existing users.
     */
    public function run(): void
    {
        // Assign admin role to user ID 1 (System Administrator)
        $admin = User::find(1);
        if ($admin && !$admin->hasRole('admin')) {
            $admin->assignRole('admin');
            $this->command->info('Assigned admin role to: ' . $admin->email);
        }

        // Assign staff role to all other users who don't have a role
        User::whereDoesntHave('roles')->each(function ($user) {
            $user->assignRole('staff');
            $this->command->info('Assigned staff role to: ' . $user->email);
        });

        // Also activate the admin user
        if ($admin) {
            $admin->update(['is_active' => true]);
            $this->command->info('Activated admin user');
        }
    }
}
