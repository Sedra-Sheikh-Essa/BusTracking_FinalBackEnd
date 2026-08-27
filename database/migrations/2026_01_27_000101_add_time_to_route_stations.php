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
        Schema::table('route_stations', function (Blueprint $table) {
            //
                $table->float('distance_to_next')->nullable();
                $table->timestamp('time_to_next')->nullable(); // بالدقائق
                    
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('route_stations', function (Blueprint $table) {
            //
        });
    }
};
