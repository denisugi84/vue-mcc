<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Admin',
                'description' => 'System Administrator',
                'permissions' => [
                    ['name' => 'MSAO', 'read' => true, 'write' => true, 'create' => true],
                    ['name' => 'MSAO Planning', 'read' => true, 'write' => true, 'create' => true],
                    ['name' => 'User Management', 'read' => true, 'write' => true, 'create' => true],
                ],
            ],
            [
                'name' => 'Maintenance Support',
                'description' => 'Maintenance Support Staff',
                'permissions' => [
                    ['name' => 'MSAO', 'read' => true, 'write' => true, 'create' => true],
                    ['name' => 'MSAO Planning', 'read' => true, 'write' => true, 'create' => false],
                    ['name' => 'User Management', 'read' => true, 'write' => false, 'create' => false],
                ],
            ],
            [
                'name' => 'Production Engineer Support',
                'description' => 'Production Engineer Support Staff',
                'permissions' => [
                    ['name' => 'MSAO', 'read' => true, 'write' => false, 'create' => false],
                    ['name' => 'MSAO Planning', 'read' => true, 'write' => false, 'create' => false],
                    ['name' => 'User Management', 'read' => false, 'write' => false, 'create' => false],
                ],
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
