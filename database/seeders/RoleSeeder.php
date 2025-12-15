<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'description' => 'System Administrator'],
            ['name' => 'Maintenance Support', 'description' => 'Maintenance Support Staff'],
            ['name' => 'Production Engineer Support', 'description' => 'Production Engineer Support Staff'],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
