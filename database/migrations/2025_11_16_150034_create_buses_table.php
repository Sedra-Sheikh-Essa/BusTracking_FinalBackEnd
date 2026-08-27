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
        Schema::create('buses', function (Blueprint $table) {
            $table->id();
            $table->uuid() ;
            $table->foreignId('agency_id')->references('id')->on('agencies')->onDelete('cascade');
            $table->foreignId('driver_id')->references('id')->on('drivers')->onDelete('cascade');
            $table->foreignId('route_id')->references('id')->on('routes')->onDelete('cascade');
            $table->string('busNumber') ;
            $table->integer('capacity') ;
            $table->enum('status',['active','inactive','maintance'])->default('active') ;
            $table->date('lastMaintanceDate') ;
            $table->date('NextMaintanceDate') ;
            $table->boolean('is_insured') ;

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buses');
    }
};
