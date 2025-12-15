<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // First, add new columns for foreign keys
            $table->unsignedBigInteger('role_id')->nullable()->after('role');
            $table->unsignedBigInteger('unit_id')->nullable()->after('unit');

            // Add foreign key constraints
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('set null');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('set null');
        });

        // Migrate existing data: match role names to role_id
        $users = DB::table('users')->whereNotNull('role')->get();
        foreach ($users as $user) {
            $role = DB::table('roles')->where('name', $user->role)->first();
            if ($role) {
                DB::table('users')->where('id', $user->id)->update(['role_id' => $role->id]);
            }
        }

        // Migrate existing data: match unit names to unit_id
        $users = DB::table('users')->whereNotNull('unit')->get();
        foreach ($users as $user) {
            $unit = DB::table('units')->where('name', $user->unit)->first();
            if ($unit) {
                DB::table('users')->where('id', $user->id)->update(['unit_id' => $unit->id]);
            }
        }

        // Now drop the old string columns
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
            if (Schema::hasColumn('users', 'unit')) {
                $table->dropColumn('unit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Re-add the old columns
            $table->string('role')->nullable()->after('company');
            $table->string('unit')->nullable()->after('role');
        });

        // Migrate data back
        $users = DB::table('users')->whereNotNull('role_id')->get();
        foreach ($users as $user) {
            $role = DB::table('roles')->where('id', $user->role_id)->first();
            if ($role) {
                DB::table('users')->where('id', $user->id)->update(['role' => $role->name]);
            }
        }

        $users = DB::table('users')->whereNotNull('unit_id')->get();
        foreach ($users as $user) {
            $unit = DB::table('units')->where('id', $user->unit_id)->first();
            if ($unit) {
                DB::table('users')->where('id', $user->id)->update(['unit' => $unit->name]);
            }
        }

        // Drop foreign keys and columns
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['role_id', 'unit_id']);
        });
    }
};
