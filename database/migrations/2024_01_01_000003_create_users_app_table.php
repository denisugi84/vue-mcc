<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add additional columns to the existing `users` table created by the default migration.
        Schema::table('users', function (Blueprint $table) {
            // Keep existing id/name/email/password/timestamps from the default users table.
            // Add application-specific columns used by UserApp model.
            if (!Schema::hasColumn('users', 'full_name')) {
                $table->string('full_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username')->unique()->nullable()->after('full_name');
            }
            if (!Schema::hasColumn('users', 'company')) {
                $table->string('company')->nullable()->after('password');
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('user')->after('company');
            }
            if (!Schema::hasColumn('users', 'country')) {
                $table->string('country')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'contact')) {
                $table->string('contact')->nullable()->after('country');
            }
            if (!Schema::hasColumn('users', 'current_plan')) {
                $table->string('current_plan')->nullable()->after('contact');
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->after('current_plan');
            }
            if (!Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('status');
            }
            if (!Schema::hasColumn('users', 'billing')) {
                $table->string('billing')->nullable()->after('avatar');
            }
            if (!Schema::hasColumn('users', 'ability_rules')) {
                $table->json('ability_rules')->nullable()->after('billing');
            }
        });
    }

    public function down(): void
    {
        // Remove columns we added to the `users` table.
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'ability_rules')) {
                $table->dropColumn('ability_rules');
            }
            $cols = [
                'billing', 'avatar', 'status', 'current_plan', 'contact', 'country', 'role', 'company', 'username', 'full_name'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    // Some DB drivers (sqlite) require different handling when dropping multiple columns; drop individually.
                    $table->dropColumn($col);
                }
            }
        });
    }
};
