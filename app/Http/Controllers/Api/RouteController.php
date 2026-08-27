<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Route ;
use App\Http\Resources\RouteResource ;
use Illuminate\Support\Facades\DB;
use App\Services\RouteService;
use App\Services\ApplicationRouteService;
use Carbon\Carbon;
use Illuminate\Support\Str ;
use Illuminate\Support\Facades\Validator;
use App\Services\AlertService;
use App\Models\RouteStation ;


class RouteController extends Controller
{

    public function CountRoute()
    {
 
        $count = Route::count() ;
        return response()->json($count) ;
    }
    
    public function incrementSelectionCount(Request $request)
    {

        $request->validate([
            'RouteName' => 'required|string',
        ]);

        $route = Route::where('RouteName', $request->RouteName)->first();

        if ($route) {
         
            $route->increment('selection_count');
            return response()->json(['message' => 'Selection count updated successfully.']);
        }

        return response()->json(['message' => 'Route not found.'], 404);
    }

    public function routeStation(Request $request)
    {
        //
        
        $validator = Validator::make($request->all(), [
        'route_id' => 'required|exists:routes,id',
        'station_id' => 'required|exists:stations,id',
        'stopOrder' => 'required|integer'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        
       
       $routeStation = RouteStation::create([
            'uuid'=> Str::uuid(),
            'route_id' => $request->route_id,
            'station_id'=> $request->station_id,
            'stopOrder' => $request->stopOrder
           

        ]);
        return response()->json([
            'message' => 'Created successfully '
        ]);

    }


    public function Alerts(AlertService $alertService)
    {
        return response()->json($alertService->getAlerts()) ;

    }

 public function routeEfficiency()
    {

       

        $routes = Route::withCount('buses')->get() ;
   

        $result = $routes->map(function($route)
        {

            $requests = $route->selection_count ;
            $buses =$route->buses_count ;
          
            
            
            if($requests == 0 && $buses == 0)
            {
                $status = "خامل"  ;
                $message = "لا يوجد طلبات على هذا المسار ولا توجد باصات مخصصة له" ;
                $recommendation = "يمكن مراقبة  الطلب المستقبلي أو ازالة المسار اذا لم يعد مطلوبا" ;
                $efficiency = 0.0 ;
                
            }elseif($requests == 0 && $buses > 0)
            {
                $status = "فائض"  ;
                $message = "لا يوجد طلبات على هذا المسار ولكن يوجد باصات مخصصة له" ;
                $recommendation = "يمكن نقل الباصات الى مسارات اخرى ذات الطلب المرتفع " ;
                $efficiency = 2.0 ;
            }else
            {

            $efficiency = round($requests/$buses,2) ;

              
            if($efficiency <= 0.5){

                $status = 'فائض' ;
                $message = ' يوجد عدد باصات اكبر من الحاجة ' ;
                $recommendation = 'يمكن نقل بعض الباصات لمسارات أخرى ' ;

         

            }elseif($efficiency <= 0.8){

                $status = 'مثالي' ;
                $message = 'توزيع الباصات ممتاز' ;
                $recommendation = 'الحفاظ على التوزيع الحالي ' ;

             

            }elseif($efficiency <= 1.0){

                
                $status = 'مستقر' ;
                $message = 'حركة النقل ضمن المستوى المقبول '  ;
                $recommendation = 'الوضع الحالي جيد ' ;
                

            }
            elseif($efficiency <= 1.30){

                $status = 'مزدحم' ;
                $message = 'عدد الباصات اقل من حجم الطلب ' ;
                $recommendation = 'يفضل زيادة عدد الباصات ' ;



            }
            else{
                $status = 'حرجة' ;
                $message = 'يوجد ضغط كبير على هذا المسار ' ;
                $recommendation = 'ينصح بإضافة باصات جديدة بشكل عاجل ' ;
            }
        }
        
      
            return  [
            'RouteName' => $route->RouteName ,
            'requests' => $requests ,
            'available_buses'  => $buses ,
            'efficiency_index' => $efficiency ,
            'status' => $status,
            'message' => $message  ,
            'recommendation' => $recommendation
                    ] ;
    });

    return $result ;
    }
    public function topRoutes()
    {
        $routes = Route::orderByDesc('selection_count')
        ->take(3)->get() ;
    

        return RouteResource::collection($routes) ;
    }
    
    public function selectRoute(Request $request)
    {
        //
        $validator = Validator::make($request->all(), [
        'route_id' => 'required|exists:routes,id'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $route = Route::findOrFail($request->route_id) ;
        $route->increment('selection_count') ;

        return response()->json([
            'message' =>'Route Selected Successfully',
            'Route' => $route->RouteName,
            'selection_count' => $route->selection_count ,
        ]);

    }

    //
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $Route = Route::all() ;
        return response()->json([$Route]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $request->validate([
        'RouteName'=> 'required|string|min:3|max:255',
        'destenation'=>  'required|string|min:3|max:255',
       
        ]);

        $Route = Route::create([
            'uuid'=> Str::uuid(),
            'RouteName' => $request->RouteName,
            'destenation'=> $request->destenation,
           

        ]);
        return response()->json([
            'message' => 'Created successfully '
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        //
        $Route = Route::findOrFail($request->id) ;
        return response()->json([$Route]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        //
        $Route = Route::findOrFail($request->id) ;
        $request->validate([
            'RouteName'=> 'required|string|min:3|max:255',
            'destenation'=>  'required|string|min:3|max:255',
           
            ]);

       if(!$Route){
        return $this->apiResponse(null, false, 'Not Found This Route', 409);

       }

            $data = [
                'uuid'=> Str::uuid(),
                'RouteName' => $request->RouteName,
                'destenation'=> $request->destenation,
    
            ];
            $Route->update($data);
            return response()->json([
                'message' => 'Updated successfully '
            ]);


    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        //
        $Route = Route::findOrFail($request->id) ;
        $Route->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }

  

public function getStationsByRouteName(Request $request)
    {
        // اسم المسار القادم من المستخدم
        $routeName = $request->input('RouteName');

        // البحث عن المسار بالاسم
        $route = Route::where('RouteName', $routeName)->firstOrFail();

        // جلب المحطات مرتبة
        $stations = $route->stationsOrder()->get()->map(function ($station) {
            return [

                'StationName' => $station->StationName,
                'Latitude'  => $station->Latitude,
                'Longitude' => $station->Longitude,
                'Order'     => $station->pivot->stopOrder,
            ];
        });

        return response()->json([
            'RouteName'  => $route->RouteName,
            'destenation' => $route->destenation,
            'stations'    => $stations
        ]);
    }



// دالة حساب المسافة
private function calculateDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

// تحويل الدقائق إلى timestamp
private function minutesToTimestamp($minutes)
{
    if ($minutes === null) {
        return null;
    }

    $seconds = round($minutes * 60);

    return Carbon::now()->addSeconds($seconds);
}

// الدالة الأساسية
public function calculateAndStoreDistances(Request $request)
{
    $busSpeed = 30; // كم/ساعة
    $stopDelaySeconds = 20;

    $route = Route::where('RouteName', 'LIKE', $request->RouteName)->first();

    if (!$route) {
        return response()->json([
            'message' => 'Route not found'
        ], 404);
    }

    $stations = $route->stationsOrder;

    $stationsData = [];

    foreach ($stations as $index => $current) {

        $next = $stations[$index + 1] ?? null;

        $distance = null;
        $timeMinutes = null;
        $timeTimestamp = null;

        if ($next) {

            // حساب المسافة
            $distance = round($this->calculateDistance(
                $current->Latitude,
                $current->Longitude,
                $next->Latitude,
                $next->Longitude
            ), 2);

            // حساب الزمن بالدقائق
            $timeMinutes = ($distance / $busSpeed) * 60;

            // إضافة وقت التوقف
            $timeMinutes += $stopDelaySeconds / 60;

            $timeMinutes = round($timeMinutes, 2);

            // تحويل إلى timestamp
            $timeTimestamp = $this->minutesToTimestamp($timeMinutes);

            // تخزين في DB
            DB::table('route_stations')
                ->where('route_id', $route->id)
                ->where('station_id', $current->id)
                ->update([
                    'distance_to_next' => $distance,
                    'time_to_next' => $timeTimestamp
                ]);
        }
        else {

            DB::table('route_stations')
                ->where('route_id', $route->id)
                ->where('station_id', $current->id)
                ->update([
                    'distance_to_next' => null,
                    'time_to_next' => null
                ]);
        }

        $stationsData[] = [
            'name' => $current->StationName,
            'latitude' => $current->Latitude,
            'longitude' => $current->Longitude,
            'distance_to_next' => $distance,

            // ✅ عرض الوقت فقط بدون تاريخ
            'time_to_next' => $timeTimestamp
                ? Carbon::parse($timeTimestamp)->format('H:i:s')
                : null
        ];
    }

    return response()->json([
        'route' => [
            'name' => $route->RouteName,
            'stations' => $stationsData
        ],
        'message' => 'Time stored as timestamp and displayed as time only'
    ]);
}


    public function segment(RouteService $service, Request $request)
{
    return response()->json([
        'data' => $service->getSegmentPolyline(
            $request->from,
            $request->to
        )
    ]);
}

    public function segmentApplication(ApplicationRouteService $service, Request $request)
{
    return response()->json([
        'data' => $service->getSegmentPolyline(
            $request->from,
            $request->to
        )
    ]);
}
public function full(RouteService $service, Request $request)
{
    return response()->json([
        'data' => $service->getFullPolyline(
            $request->route_id,
            $request->direction
        )
    ]);
}

public function fullApplication(ApplicationRouteService $service, Request $request)
{
    return response()->json([
        'data' => $service->getFullPolyline(
            $request->route_id,
            $request->direction
        )
    ]);
}




}