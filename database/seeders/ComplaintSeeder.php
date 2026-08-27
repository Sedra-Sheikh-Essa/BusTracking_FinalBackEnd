<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Complaint ;
use Illuminate\Support\Str ;


class ComplaintSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 1 ,
            'user_id'=> 1,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-02-01',
            'tracking_code' => 'ddd'

        ]) ;

          //

          Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 1 ,
            'user_id'=> 2,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-05-01',
            'tracking_code' => 'wwwwwe'

        ]) ;

        //
        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 1 ,
            'user_id'=> 2,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-07-02',
            'tracking_code' => 'kckc'

        ]) ;

        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 1 ,
            'user_id'=> 3,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-04-06',
            'tracking_code' => 'iaiaia'

        ]) ;

        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 11 ,
            'user_id'=> 2,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-05-01',
            'tracking_code' => 'lalala'

        ]) ;

        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 11 ,
            'user_id'=> 3,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-07-05',
            'tracking_code' => 'isis'

        ]) ;

        Complaint::create([
            'uuid'=>Str::uuid(),
            'bus_id' => 2 ,
            'user_id'=> 2,
            'type' => 'driver',
            'description' =>' هذه الشكوى قيد المعالجة ',
            'status'=> 'pending',
            'incidentDate' =>'2026-03-19',
            'tracking_code' => 'kakakaqq'

        ]) ;



        
        
  
    }
}
