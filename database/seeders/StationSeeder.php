<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Station ;
use Illuminate\Support\Str ;

class StationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        Station::create([
            'uuid'=>Str::uuid(),
            'StationName' =>'محطة الجامعة',
            'Latitude'=>'34.7321',
            'Longitude' =>'36.7135'
           
        ]) ;

        Station::create([
            'uuid'=>Str::uuid(),
            'StationName' =>'محطة الغوطة',
            'Latitude'=>'34.7310',
            'Longitude' =>'36.7180'
           
        ]) ;


        Station::create([
            'uuid'=>Str::uuid(),
            'StationName' =>'محطة الساعة',
            'Latitude'=>'34.7300',
            'Longitude' =>'36.7200'
           
        ]) ;



   
    }
}
