<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $adminRole = Role::create(['name' => 'admin']);
        $staffRole = Role::create(['name' => 'staff']);

        // Create permissions (for future use)
        $permissions = [
            'beneficiary.view',
            'beneficiary.create',
            'beneficiary.update',
            'beneficiary.delete',
            'assistance.view',
            'assistance.create',
            'assistance.override', // Force override 90-day rule
            'reports.view',
            'reports.export',
            'users.manage',
            'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Assign all permissions to admin
        $adminRole->givePermissionTo(Permission::all());

        // Assign limited permissions to staff
        $staffRole->givePermissionTo([
            'beneficiary.view',
            'beneficiary.create',
            'beneficiary.update',
            'assistance.view',
            'assistance.create',
            'assistance.override', // Staff can also override (with justification logged)
            'reports.view',
        ]);
    }
}
