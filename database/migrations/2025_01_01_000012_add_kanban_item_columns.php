<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kanban_items', function (Blueprint $table) {
            if (!Schema::hasColumn('kanban_items', 'due_date')) {
                $table->datetime('due_date')->nullable()->after('description');
            }
            if (!Schema::hasColumn('kanban_items', 'labels')) {
                $table->json('labels')->nullable()->after('due_date');
            }
            if (!Schema::hasColumn('kanban_items', 'members')) {
                $table->json('members')->nullable()->after('labels');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kanban_items', function (Blueprint $table) {
            $cols = ['due_date', 'labels', 'members'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('kanban_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
