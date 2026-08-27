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
        Schema::create('traffic_datas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->references('id')->on('routes')->onDelete('cascade');
            $table->enum('direction', ['ذهاب', 'إياب']);
            $table->integer('streetNumber');
            $table->string('start_point'); // نقطة البداية
            $table->string('end_point'); // نقطة النهاية
            $table->string('file_path');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('traffic_datas');
    }
};
