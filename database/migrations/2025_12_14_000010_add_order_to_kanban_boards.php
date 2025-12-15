<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('kanban_boards', function (Blueprint $table) {
            $table->integer('order')->default(9999)->after('items_ids');
        });

        // Backfill preferred order
        $preferred = [
            'Pool',
            'PES-Boeing',
            'PES-Airbus',
            'TLG',
            'TLH',
            'TLN',
            'DPS',
            'UPG',
            'SUB',
            'KNO',
            'HLP',
            'SRG',
            'YIA',
        ];

        foreach ($preferred as $idx => $title) {
            DB::table('kanban_boards')->where('title', $title)->update(['order' => $idx]);
        }

        // Ensure Pool exists and set order 0
        $pool = DB::table('kanban_boards')->where('title', 'Pool')->first();
        if (!$pool) {
            DB::table('kanban_boards')->insert([
                'title' => 'Pool',
                'items_ids' => json_encode([]),
                'order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('kanban_boards')->where('id', $pool->id)->update(['order' => 0]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('kanban_boards', function (Blueprint $table) {
            $table->dropColumn('order');
        });
    }
};
