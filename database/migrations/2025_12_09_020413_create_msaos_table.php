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
        Schema::create('msaos', function (Blueprint $table) {
            $table->id();
            $table->string('msao_number')->unique();
            $table->unsignedBigInteger('aircraft_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('status_id');
            $table->date('plan_date')->nullable();
            $table->date('actual_date')->nullable();
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('dfp_path')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('aircraft_id')->references('id')->on('aircrafts')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('category_msao')->onDelete('cascade');
            $table->foreign('status_id')->references('id')->on('status_msao')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('msaos');
    }
};
