<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Route ;
use Illuminate\Support\Str ;

class RouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Route::create([
            'uuid'=>Str::uuid(),
            'RouteName' =>'خط الجامعة – الساعة ',
            'destenation'=>' 111',
           
        ]) ;


    }
}
