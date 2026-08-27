<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Trip ;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon ;


class TripController extends Controller
{

      
   public function store(Request $request)
   {
 
       $request->validate([
           'busNumber' => 'required|exists:buses,busNumber',
           'RouteName' => 'required|exists:routes,RouteName',
           'startTime' => 'required|date_format:H:i:s',
           'endTime' => 'required|date_format:H:i:s',
           'status' => 'required|string|in:completed,canceled,inProgress',
           'DayDate' => 'required|date',
       ]);

    $bus = Bus::Where('busNumber',$request->busNumber)->first() ;
    $route = Route::Where('RouteName',$request->RouteName)->first() ;

       if($bus->route_id != $route->id)
       {
         return response()->json(['message' => 'This Bus dont work on this Route ,please verify if Bus work on Correct Route ']);
       }

       $trip = Trip::create([
        'uuid'=> Str::uuid(),
        'bus_id' => $bus->id ,
        'route_id'=> $route->id,
        'startTime'=>$request->startTime,
        'endTime'=>$request->endTime,
        'status'=>$request->status ,
        'DayDate' =>$request->DayDate,
       

    ]);

       return response()->json(['message' => 'Tripe created successfully.', 'data' => $trip], 201);
   }

  
   public function destroy(Request $request)
   {
       $trip = Trip::Where('id',$request->trip_id)->first();

       if (!$trip) {
           return response()->json(['message' => 'Tripe not found.'], 404);
       }

       $trip->delete();

       return response()->json(['message' => 'Tripe deleted successfully.']);
   }


    
public function topBuses()
{
    $buses = Trip::select('bus_id')
        ->where('status','completed')
        ->selectRaw('COUNT(*) as totalTrips')
        ->groupBy('bus_id')
        ->orderByDesc('totalTrips')
        ->with(['bus:id,busNumber'])
        ->get();

    if ($buses->isEmpty()) {
        return response()->json(['message' => 'No trips found']);
    }


    return response()->json([
        'buses' => $buses ,

    ]);
}

   

    public function tripDurations()
    {
        $trips = Trip::select('id', 'startTime', 'endTime')->get();
    
        if ($trips->isEmpty()) {
            return response()->json(['message' => 'No trips found']);
        }
    
        // حساب مدة كل رحلة
        $tripsWithDuration = $trips->map(function ($trip) {
            $duration = \Carbon\Carbon::parse($trip->endTime)
                ->diffInMinutes(\Carbon\Carbon::parse($trip->startTime));
    
            return [
                'id'        => $trip->id,
                'startTime' => $trip->startTime,
                'endTime'   => $trip->endTime,
                'duration'  => $duration
            ];
        });
    
        // أطول رحلة
        $longest = $tripsWithDuration->sortByDesc('duration')->first();
    
        // أقصر رحلة
        $shortest = $tripsWithDuration->sortBy('duration')->first();
    
        return response()->json([
            'totalTrips'     => $trips->count(),
            'averageMinutes' => round($tripsWithDuration->avg('duration'), 2),
    
            'longestTrip' => [
                'trip_id'   => $longest['id'],
                'duration'  => $longest['duration'],
                'startTime' => $longest['startTime'],
                'endTime'   => $longest['endTime'],
            ],
    
            'shortestTrip' => [
                'trip_id'   => $shortest['id'],
                'duration'  => $shortest['duration'],
                'startTime' => $shortest['startTime'],
                'endTime'   => $shortest['endTime'],
            ],
        ]);
    }


    public function busCountStructured()
    {
        $rows = Trip::select(
                'DayDate',
                'route_id',
                DB::raw('COUNT(DISTINCT bus_id) as buses_count')
            )
            ->groupBy('DayDate', 'route_id')
            ->orderBy('DayDate', 'desc')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $date = $row->DayDate;
            $routeKey = 'route_' . $row->route_id;

            if (!isset($result[$date])) {
                $result[$date] = [];
            }

            $result[$date][$routeKey] = $row->buses_count;
        }

        return response()->json($result);
    }

    //
    public function tripsPerDay()
{
    $trips = DB::table('trips')
        ->join('routes', 'trips.route_id', '=', 'routes.id')
        ->select(
            'trips.route_id',
            'routes.RouteName',
            'trips.DayDate',
            DB::raw('COUNT(*) as trips_count')
        )
        ->groupBy('trips.route_id', 'routes.RouteName', 'trips.DayDate')
        ->orderBy('trips.DayDate', 'asc')
        ->get();

    return response()->json($trips);
}

    

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

   

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

   
}
