<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {     if (!Schema::hasTable('bus_station_logs')) {
        Schema::create('bus_station_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_id')->references('id')->on('buses')->onDelete('cascade');
            $table->foreignId('station_id')->references('id')->on('stations')->onDelete('cascade'); 
            $table->foreignId('route_id')->references('id')->on('routes')->onDelete('cascade');  
            $table->uuid('uuid')->unique();
            $table->timestamp('arrival_time')->nullable();
            $table->timestamp('departure_time')->nullable();
            $table->timestamp('stop_duration');
            $table->timestamp('travel_time_from_prev')->nullable();
            $table->integer('station_order');
            $table->enum('direction', ['ذهاب', 'إياب']);

            $table->timestamps();

        });
    }
    }

    public function down()
    {
        Schema::dropIfExists('bus_station_logs');
    }

};
