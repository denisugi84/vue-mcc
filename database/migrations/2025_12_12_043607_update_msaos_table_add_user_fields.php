<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('msaos', function (Blueprint $table) {
            // Rename columns
            $table->renameColumn('plan_date', 'create_date');
            $table->renameColumn('actual_date', 'close_date');
            
            // Add new user fields
            $table->unsignedBigInteger('user_id')->nullable()->after('status_id');
            $table->unsignedBigInteger('create_id')->nullable()->after('user_id');
            
            // Add foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('create_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('msaos', function (Blueprint $table) {
            // Drop foreign keys
            $table->dropForeign(['user_id']);
            $table->dropForeign(['create_id']);
            
            // Drop columns
            $table->dropColumn('user_id');
            $table->dropColumn('create_id');
            
            // Rename columns back
            $table->renameColumn('create_date', 'plan_date');
            $table->renameColumn('close_date', 'actual_date');
        });
    }
};
