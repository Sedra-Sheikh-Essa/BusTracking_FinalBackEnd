<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Route;
use App\Models\Maintenance;
use App\Models\Insurance;
use App\Models\Bus ;


class AlertService
{
    public function getAlerts()
    {
        $alerts = [];

        $Insurances = Insurance::with('bus')->get();

        foreach ($Insurances as $Insurance) {

            /*
            |--------------------------------------------------------------------------
            | Insurance Expired
            |--------------------------------------------------------------------------
            */

            if ($Insurance->ExpireDate < now()) {

                $Insurance->status ='expired' ;
                $Insurance->save() ;

                $alerts[] = [

                    'type' => 'خطر',
                    'title' => 'تأمين منتهي',
                    'message' =>
                        'تأمين الباص رقم '.$Insurance->bus->busNumber.' منتهي'
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Insurance Expiring Soon
            |--------------------------------------------------------------------------
            */

            elseif (
                now()->diffInDays($Insurance->ExpireDate) <= 7) {

                $alerts[] = [
                    'type' => 'warning',
                    'title' => 'قرب انتهاء التأمين',
                    'message' =>
                        'تأمين الباص رقم '.$Insurance->bus->busNumber.' سينتهي خلال أسبوع'
                ];
            }
        }
            /*
            |--------------------------------------------------------------------------
            | Maintenance Due
            |--------------------------------------------------------------------------
            */
       
            $Maintenances = Maintenance::with('bus')->get() ;

            foreach($Maintenances as $Maintenance){
                
                 //upcoming Maintenance

            if ($Maintenance->NextMaintanceDate > now() && now()->diffInDays($Maintenance->NextMaintanceDate) <=3)
            {

                $alerts[] = [
                    'type' => 'info',
                    'title' => 'موعد صيانة',
                    'message' =>
                        '  الباص رقم  '.$Maintenance->bus->busNumber.'لديه صيانة قريبة '
                ];
            }
            //overdue Maintenance
            elseif($Maintenance->NextMaintanceDate < now()){

                $alerts[] = [
                    'type' => 'danger',
                    'title' => 'صيانة متأخرة',
                    'message' =>
                        '  الباص رقم  '.$Maintenance->bus->busNumber.'لديه صيانة متأخرة '
                ];

            }
               

               
            }
            /*
            Status Of Buses (Is_Insured??1:0)
            */ 

            $buses =  Bus::all() ;
           

            foreach ($buses as $bus) {
                $hasInsurance = Insurance::where('bus_id',$bus->id)->exists() ;
               
            
                    $bus->is_insured = $hasInsurance ? 1 : 0 ;
                    $bus->save() ;
                

            }

            $NotInsured = Bus:: where('is_insured', 0)->pluck('busNumber')->implode(',') ;
            
   
            
            $alerts[] = [
                'type' => 'danger',
                'title' => ' هذه الباصات غير مأمنة',
                'message' =>
                    ' الباصات ذات الارقام التالية  '. $NotInsured .'غير مأمنة '
            ];



        /*
        |--------------------------------------------------------------------------
        | Route Alerts
        |--------------------------------------------------------------------------
        */

        $routes = Route::withCount('buses')->get() ;

        foreach ($routes as $route) {

            $requests = $route->selection_count ;
            $buses =$route->buses_count ;
    
            $efficiency = $requests > 0 ?round($buses/$requests,2) : 0;
    
            if($efficiency <= 0.2){
    
                $alerts[] = [
                    'type' => 'تحذير',
                    'title' => 'ضغط على المسار',
                    'message' =>
                        'المسار '.$route->RouteName.' يحتاج باصات إضافية'
                ];
    
                }elseif($efficiency <= 0.5){
    
                 
                    $alerts[] = [
                        'type' => 'مزدحم',
                        'title' => 'عدد الباصات اقل من حجم الطلب ',
                        'message' =>
                            'المسار '.$route->RouteName.'يفضل زيادة عدد باصاته '
                    ];
    
                }
                else{
                    $status = 'فائض' ;
                    $message = ' يوجد عدد باصات اكبر من الحاجة ' ;
                    $recommendation = 'يمكن نقل بعض الباصات لمسارات أخرى ' ;
                    $alerts[] = [
                        'type' => 'فائض',
                        'title' => 'يوجد عدد باصات اكبر من الحاجة ',
                        'message' =>
                            'المسار '.$route->RouteName.'يمكن نقل بعض الباصات فيه لمسارات أخرى '
                    ];
                }

           
 

        }

        return $alerts;
    }

    
} 