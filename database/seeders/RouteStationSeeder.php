<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\RouteStation ;
use Illuminate\Support\Str ;


class RouteStationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        RouteStation::create([
            'uuid'=>Str::uuid(),
            'station_id' =>'',
            'route_id'=>'',
            'stopOrder' =>''
           
        ]) ;

    }

}        
