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
        if (!Schema::hasTable('bus_station_logs')) {
        Schema::table('bus_station_logs', function (Blueprint $table) {
            // إضافة trip_id كعمود bigint بدون auto_increment
            $table->bigInteger('trip_id')->unsigned()->nullable()->after('id');

            // إضافة المفتاح الخارجي
            $table->foreign('trip_id')
                ->references('id')
                ->on('trips')
                ->onDelete('cascade');
        });
    }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bus_station_logs', function (Blueprint $table) {
            $table->dropForeign(['trip_id']);
            $table->dropColumn('trip_id');
        });
    }
};
