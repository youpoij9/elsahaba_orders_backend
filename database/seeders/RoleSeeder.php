<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Seed roles and one test user per role.
     */
    public function run(): void
    {
        // Create all application roles
        $roles = [
            'manager',
            'inventory_manager',
            'accountant',
            'worker',
            'driver',
            'sales_rep',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Seed one test user per role
        $users = [
            [
                'name'     => 'Test Manager',
                'email'    => 'manager@test.com',
                'phone'    => '+201000000001',
                'password' => Hash::make('password'),
                'role'     => 'manager',
            ],
            [
                'name'     => 'Test Inventory',
                'email'    => 'inventory@test.com',
                'phone'    => '+201000000002',
                'password' => Hash::make('password'),
                'role'     => 'inventory_manager',
            ],
            [
                'name'     => 'Test Accountant',
                'email'    => 'accountant@test.com',
                'phone'    => '+201000000003',
                'password' => Hash::make('password'),
                'role'     => 'accountant',
            ],
            [
                'name'     => 'Test Worker',
                'email'    => 'worker@test.com',
                'phone'    => '+201000000004',
                'password' => Hash::make('password'),
                'role'     => 'worker',
            ],
            [
                'name'     => 'Test Driver',
                'email'    => 'driver@test.com',
                'phone'    => '+201000000005',
                'password' => Hash::make('password'),
                'role'     => 'driver',
            ],
            [
                'name'     => 'Test Sales',
                'email'    => 'sales@test.com',
                'phone'    => '+201000000006',
                'password' => Hash::make('password'),
                'role'     => 'sales_rep',
            ],
        ];

        foreach ($users as $userData) {
            $role = $userData['role'];
            unset($userData['role']);

            $user = User::firstOrCreate(
                ['phone' => $userData['phone']],
                $userData
            );

            $user->syncRoles([$role]);
        }
    }
}
