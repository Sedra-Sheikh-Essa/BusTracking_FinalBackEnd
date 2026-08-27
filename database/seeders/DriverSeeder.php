<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Driver ;
use Illuminate\Support\Str ;

class DriverSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Driver::create([
            'uuid'=>Str::uuid(),
            'DriverName'=>'اسماعيل اسماعيل',
            'email'=>'ismaiil@gmail.com',
            'phone'=>'09364782145',
            'age'=>35,
            'EmploymentDate'=>'2018-12-19',
            'LicenseNumber'=>'123987',
            'YearOfExperience'=>'7',
            'status'=> 'active',
            'rate'=> '5',
            'text'=> 'no thing',
            'type'=> 'essential',

        ]) ;

          //
          Driver::create([
            'uuid'=>Str::uuid(),
            'DriverName'=>'حبيب ادريس',
            'email'=>'habib25@gmail.com',
            'phone'=>'0987256143',
            'age'=>37,
            'EmploymentDate'=>'2019-10-19',
            'LicenseNumber'=>'555555',
            'YearOfExperience'=>'6',
            'status'=> 'active',
            'rate'=> '5',
            'text'=> 'no thing',
            'type'=> 'essential',

        ]) ;

        
          //
          Driver::create([
            'uuid'=>Str::uuid(),
            'DriverName'=>'شريف حوري',
            'email'=>'sharifho@gmail.com',
            'phone'=>'0947222658',
            'age'=>38,
            'EmploymentDate'=>'2019-11-22',
            'LicenseNumber'=>'777774',
            'YearOfExperience'=>'6',
            'status'=> 'active',
            'rate'=> '5',
            'text'=> 'no thing',
            'type'=> 'essential',

        ]) ;

        
          //
          Driver::create([
            'uuid'=>Str::uuid(),
            'DriverName'=>'ميلاد سالم',
            'email'=>'melad@gmail.com',
            'phone'=>'0933345786',
            'age'=>40,
            'EmploymentDate'=>'2017-10-19',
            'LicenseNumber'=>'333336',
            'YearOfExperience'=>'8',
            'status'=> 'active',
            'rate'=> '5',
            'text'=> 'no thing',
            'type'=> 'essential',

        ]) ;
    }
}
