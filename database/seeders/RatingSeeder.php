<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Rating ;
use Illuminate\Support\Str ;


class RatingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Rating::create([
            'uuid'=>Str::uuid(),
            'rate' => 2 ,
            'user_id'=> 2,
            'comment' => 'driver',
            'driver_id' =>'12',
            'type'=> 'driver',

        ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 4 ,
                'user_id'=> 2,
                'comment' => 'لابئس',
                'driver_id' =>'12',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 4 ,
                'user_id'=> 1,
                'comment' => 'جيد',
                'driver_id' =>'9',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 5 ,
                'user_id'=> 4,
                'comment' => 'جيد',
                'driver_id' =>'9',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 5 ,
                'user_id'=> 3,
                'comment' => 'جيد',
                'driver_id' =>'9',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 3 ,
                'user_id'=> 1,
                'comment' => 'لابئس',
                'driver_id' =>'9',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 4 ,
                'user_id'=> 2,
                'comment' => 'جيد',
                'driver_id' =>'7',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 5 ,
                'user_id'=> 3,
                'comment' => 'جيد',
                'driver_id' =>'7',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 1 ,
                'user_id'=> 3,
                'comment' => 'لابئس',
                'driver_id' =>'7',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 4 ,
                'user_id'=> 2,
                'comment' => 'جيد',
                'driver_id' =>'3',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 5 ,
                'user_id'=> 3,
                'comment' => 'جيد',
                'driver_id' =>'3',
                'type'=> 'driver',
    
            ]) ;

             //
             Rating::create([
                'uuid'=>Str::uuid(),
                'rate' => 5 ,
                'user_id'=> 4,
                'comment' => 'ممتاز',
                'driver_id' =>'3',
                'type'=> 'driver',
    
            ]) ;


    }
}
