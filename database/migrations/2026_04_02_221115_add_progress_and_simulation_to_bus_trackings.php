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
        if (!Schema::hasTable('bus_trackings')) {
        Schema::table('bus_trackings', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress')->nullable()->after('speed');

        $table->boolean('is_simulated')
              ->default(0)
              ->after('progress');
        });
    }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bus_trackings', function (Blueprint $table) {
            //
        });
    }
};
