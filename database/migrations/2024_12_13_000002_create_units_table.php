<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Insert default units
        DB::table('units')->insert([
            ['name' => 'JKTTLC-1', 'description' => 'Jakarta Technical Line Centre 1', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'JKTTLC-2', 'description' => 'Jakarta Technical Line Centre 2', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'JKTTLC-3', 'description' => 'Jakarta Technical Line Centre 3', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
