<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Maintenance ;
use Illuminate\Support\Str ;

class maintenanceSeeder extends Seeder
{

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>'فحص زيت المحرك وتبديل الفلاتر ',
            'lastMaintanceDate' =>'2025-06-01 ',
            'NextMaintanceDate' =>'2025-09-01 ' ,
            'bus_id'=> 11,
           
        ]) ;


         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>'تبديل بطانات الفرامل الأمامية والخلفية ',
            'lastMaintanceDate' =>'2025-05-20',
            'NextMaintanceDate' =>'2025-10-20' ,
            'bus_id'=> 7,
           
        ]) ;


         //
      
         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'heavy',
            'description'=>'إصلاح خلل في الدينمو ',
            'lastMaintanceDate' =>'2025-04-10 ',
            'NextMaintanceDate' =>'2025-08-10' ,
            'bus_id'=>3,
           
        ]) ;


         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'heavy',
            'description'=>'تنظيف البخاخات وضبط العزم',
            'lastMaintanceDate' =>'2026-07-15',
            'NextMaintanceDate' =>'2026-11-15' ,
            'bus_id'=> 1,
           
        ]) ;
     
         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>'تبديل الإطارات الأمامية بسبب التآكل ',
            'lastMaintanceDate' =>'2026-05-01',
            'NextMaintanceDate' =>'2026-09-01' ,
            'bus_id'=> 9 ,
           
        ]) ;

         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>'فحص شامل للهيكل والتعليق',
            'lastMaintanceDate' =>'2025-07-01',
            'NextMaintanceDate' =>' 2025-10-01 ' ,
            'bus_id'=> 14,
           
        ]) ;


         //
         
         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'heavy',
            'description'=>'إصلاح خلل في البطارية ',
            'lastMaintanceDate' =>'2026-05-20 ',
            'NextMaintanceDate' =>'2026-10-20 ' ,
            'bus_id'=> 5,
           
        ]) ;


         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>'تبديل الإطارات الخلفية ',
            'lastMaintanceDate' =>'2026-04-25',
            'NextMaintanceDate' =>' 2026-08-25' ,
            'bus_id'=> 4
           
        ]) ;
    
         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'daily',
            'description'=>' تبديل زيت المحرك وفحص مضخة الوقود ',
            'lastMaintanceDate' =>'2026-03-01',
            'NextMaintanceDate' =>'2026-06-01' ,
            'bus_id'=> 15,
           
        ]) ;
       
         //

         Maintenance::create([
            'uuid'=>Str::uuid(),
            'maintenanceType' =>'periodic',
            'description'=>' فحص نظام التوجيه ومعايرة المقود ',
            'lastMaintanceDate' =>'2026-05-10 ',
            'NextMaintanceDate' =>'2026-09-10' ,
            'bus_id'=> 3,
           
        ]) ;
    }
}
