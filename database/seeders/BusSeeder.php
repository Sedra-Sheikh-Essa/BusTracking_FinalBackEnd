<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Bus ;
use Illuminate\Support\Str ;

class BusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
          //
          Bus::create([
            'uuid'=>Str::uuid(),
            'agency_id'=>'اسماعيل اسماعيل',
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
    }

}
