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
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->uuid() ;
            $table->foreignId('bus_id')->references('id')->on('buses')->onDelete('cascade');
            $table->foreignId('route_id')->references('id')->on('routes')->onDelete('cascade');
            $table->time('startTime') ;
            $table->time('endTime') ;
            $table->enum('status',['completed','canceled','inProgress'])->default('inProgress') ;
            $table->foreignId('day_id')->references('id')->on('work_days')->onDelete('cascade');
            $table->date('DayDate') ;

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
