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
        Schema::create('insurances', function (Blueprint $table) {
            $table->id();
            $table->uuid() ;
            $table->foreignId('bus_id')->references('id')->on('buses')->onDelete('cascade');
            $table->string('insuranceProvider') ;
            $table->integer('policyNumber') ;
            $table->enum('coverageType',['liability','full','partial'])->default('full') ;
            $table->date('startDate') ;
            $table->date('ExpireDate') ; 
            $table->decimal('premuimAmount') ;
            $table->enum('status',['active','expired','pending'])->default('pending') ;
            $table->text('text') ;

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insurances');
    }
};
