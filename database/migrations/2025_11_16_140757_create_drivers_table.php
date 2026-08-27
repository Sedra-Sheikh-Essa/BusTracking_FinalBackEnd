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
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->uuid() ;
            $table->string('DriverName') ;
            $table->string('email')->unique();
            $table->string('phone')->unique() ;
            $table->integer('age') ;
            $table->date('EmploymentDate') ;
            $table->integer('LicenseNumber')->unique() ;
            $table->integer('YearOfExperience') ;
            $table->enum('status',['active','inactive','vacation'])->default('active') ;
            $table->integer('rate') ;
            $table->text('text');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
