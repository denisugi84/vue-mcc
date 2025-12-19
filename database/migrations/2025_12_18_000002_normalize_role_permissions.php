<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = DB::table('roles')->get();

        foreach ($roles as $role) {
            if (empty($role->permissions)) continue;

            $perms = json_decode($role->permissions, true);
            if (!is_array($perms)) continue;

            $normalized = array_map(function ($p) {
                return [
                    'name' => $p['name'] ?? '',
                    'read' => isset($p['read']) ? (bool) $p['read'] : false,
                    'write' => isset($p['write']) ? (bool) $p['write'] : false,
                    'create' => isset($p['create']) ? (bool) $p['create'] : false,
                ];
            }, $perms);

            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($normalized)]);
        }
    }

    public function down(): void
    {
        // no-op
    }
};
