<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Insurance ;
use Illuminate\Support\Str ;

class InsuranceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 11,
            'insuranceProvider' =>'شركة المتحدة للتأمين – حمص ',
            'policyNumber' => 2025-5511,	
             'coverageType' => 'full' ,
             'startDate' => '2025-01-10 ' ,
             'ExpireDate' => '2026-01-10 ' ,
             'premuimAmount' => 350000 ,
             'status' => 'expired' ,
             'text'  => 'تأمين شامل مع تغطية الحوادث داخل محافظة حمص'
           
        ]) ;
     
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 12,
            'insuranceProvider' =>'السورية للتأمين – فرع حمص  ',
            'policyNumber' => 1-8821,	
             'coverageType' => 'partial' ,
             'startDate' => '2026-08-01' ,
             'ExpireDate' => '2027-08-01' ,
             'premuimAmount' => 180000,
             'status' => 'active' ,
             'text'  => 'تأمين ضد الغير يغطي الأضرار الخارجية فقط '
           
        ]) ;

        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 7,
            'insuranceProvider' =>'الوطنية للتأمين – حمص ',
            'policyNumber' =>2-7719,	
             'coverageType' => 'full' ,
             'startDate' => '2026-03-15' ,
             'ExpireDate' => '2027-03-15' ,
             'premuimAmount' => 420000 ,
             'status' => 'active' ,
             'text'  => 'يشمل الحوادث والسرقة والحريق
             '
           
        ]) ;
  
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 9,
            'insuranceProvider' =>'المتحدة للتأمين ',
            'policyNumber' => 4-9923 ,	
             'coverageType' => 'partial' ,
             'startDate' => '2026-05-01' ,
             'ExpireDate' => '2027-05-01' ,
             'premuimAmount' => 150000 ,
             'status' => 'active' ,
             'text'  => 'تأمين أساسي للخطوط داخل مدينة حمص'
           
        ]) ;

        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 3,
            'insuranceProvider' =>'السورية للتأمين ',
            'policyNumber' => 2-4410,	
             'coverageType' => 'full' ,
             'startDate' => '2025-11-20' ,
             'ExpireDate' => '2026-11-20' ,
             'premuimAmount' => 390000 ,
             'status' => 'active' ,
             'text'  => 'يشمل الأضرار الناتجة عن الحوادث والاصطدام'
           
        ]) ;
       
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 14,
            'insuranceProvider' =>' الوطنية للتأمين',
            'policyNumber' => 3-5520 ,	
             'coverageType' => 'full' ,
             'startDate' => '2025-07-01' ,
             'ExpireDate' => '2026-07-01' ,
             'premuimAmount' => 450000 ,
             'status' => 'expired' ,
             'text'  => 'تأمين شامل للباصات العاملة على خط حمص'
           
        ]) ;

        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=>5 ,
            'insuranceProvider' =>'المتحدة للتأمين ',
            'policyNumber' => 2-3311,	
             'coverageType' => 'partial' ,
             'startDate' => '2025-10-10' ,
             'ExpireDate' => '2026-10-10' ,
             'premuimAmount' => 160000 ,
             'status' => 'active' ,
             'text'  => 'تأمين ضد الغير مع تغطية إضافية للأضرار الجانبية'           
        ]) ;
      
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 2,
            'insuranceProvider' =>'السورية للتأمين ',
            'policyNumber' => 2-1182,	
             'coverageType' => 'full' ,
             'startDate' => '2025-08-01' ,
             'ExpireDate' => '2026-08-01' ,
             'premuimAmount' => 380000 ,
             'status' => 'expired' ,
             'text'  => 'تأمين شامل للخط المباشر حمص'
           
        ]) ;

        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 18,
            'insuranceProvider' =>'الوطنية للتأمين',
            'policyNumber' => 2-6610 ,	
             'coverageType' => 'full' ,
             'startDate' => '2025-11-01' ,
             'ExpireDate' => '2026-11-01' ,
             'premuimAmount' => 410000 ,
             'status' => 'active' ,
             'text'  => 'يشمل الحوادث والأضرار الميكانيكية'
           
        ]) ;
   
        // 
        Insurance::create([
            'uuid'=>Str::uuid(),
            'bus_id'=> 20,
            'insuranceProvider' =>'المتحدة للتأمين',
            'policyNumber' => 1-9910,	
             'coverageType' => 'partial' ,
             'startDate' => '2026-06-15' ,
             'ExpireDate' => '2027-06-15' ,
             'premuimAmount' => 170000 ,
             'status' => 'active' ,
             'text'  => 'تأمين أساسي للباصات الصغيرة العاملة داخل حمص'
           
        ]) ;
    }
}
