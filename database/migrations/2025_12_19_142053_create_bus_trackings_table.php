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
       {if (!Schema::hasTable('bus_trackings')) {
        Schema::create('bus_trackings', function (Blueprint $table) {
            $table->id();
            $table->uuid() ;
            $table->timestamp('Time');                 
            $table->decimal('Latitude', 10, 7);
            $table->decimal('Longitude', 10, 7);
            $table->integer('Speed')->nullable();      
            $table->integer('Course')->nullable();     
            $table->integer('Altitude')->nullable();   
            $table->string('Location')->nullable();
            $table->boolean('Ignition')->nullable();
            $table->string('Driver')->nullable();

        
            $table->decimal('Ext_Battery', 6, 2)->nullable();
            $table->decimal('Int_Battery', 6, 2)->nullable();
            $table->integer('Sats')->nullable();
            $table->integer('Sat_Status')->nullable();
            $table->decimal('Odometer', 10, 2)->nullable();      
            $table->decimal('Daily_mileage', 10, 2)->nullable(); 
            $table->json('Media')->nullable();

            $table->unsignedBigInteger('bus_id'); // علاقة الباص
            $table->foreign('bus_id')->references('id')->on('buses')->onDelete('cascade');

    
            $table->timestamps();
        });
    }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bus_trackings');
    }
};
