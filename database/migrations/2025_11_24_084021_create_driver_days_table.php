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
        Schema::create('driver_days', function (Blueprint $table) {
            $table->id();
            $table->json('worksDay');
            $table->json('holidayDay') ;
            $table->time('startTime')->nullable() ;
            $table->time('endTime')->nullable() ;
            $table->foreignId('driver_id')->references('id')->on('drivers')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_days');
    }
};
