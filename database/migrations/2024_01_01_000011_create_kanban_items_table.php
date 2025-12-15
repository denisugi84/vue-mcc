<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kanban_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('board_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('comments')->nullable();
            $table->timestamps();
            $table->foreign('board_id')->references('id')->on('kanban_boards')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanban_items');
    }
};
