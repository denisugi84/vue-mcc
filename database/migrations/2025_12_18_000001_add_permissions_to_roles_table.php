<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('description');
        });

        // Populate sensible defaults for existing roles
        $adminPermissions = json_encode([
            ['name' => 'MSAO', 'read' => true, 'write' => true, 'create' => true],
            ['name' => 'MSAO Planning', 'read' => true, 'write' => true, 'create' => true],
            ['name' => 'User Management', 'read' => true, 'write' => true, 'create' => true],
        ]);

        $maintenancePermissions = json_encode([
            ['name' => 'MSAO', 'read' => true, 'write' => true, 'create' => true],
            ['name' => 'MSAO Planning', 'read' => true, 'write' => true, 'create' => false],
            ['name' => 'User Management', 'read' => true, 'write' => false, 'create' => false],
        ]);

        $productionPermissions = json_encode([
            ['name' => 'MSAO', 'read' => true, 'write' => false, 'create' => false],
            ['name' => 'MSAO Planning', 'read' => true, 'write' => false, 'create' => false],
            ['name' => 'User Management', 'read' => false, 'write' => false, 'create' => false],
        ]);

        DB::table('roles')->where('name', 'Admin')->update(['permissions' => $adminPermissions]);
        DB::table('roles')->where('name', 'Maintenance Support')->update(['permissions' => $maintenancePermissions]);
        DB::table('roles')->where('name', 'Production Engineer Support')->update(['permissions' => $productionPermissions]);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('permissions');
        });
    }
};
