<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bus ;
use App\Http\Resources\BusResource ;
use App\Models\Station;
use App\Models\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str ;
use Illuminate\Support\Facades\Validator;


class BusController extends Controller
{

      /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $buses = Bus::with(['driver','agency' ,'route'])->get();
        return response()->json($buses);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), [
            'agency_id' => 'required|exists:agencies,id',
            'driver_id' =>'required|exists:drivers,id',
            'route_id' => 'required|exists:routes,id',
        	'busNumber'=>'required|string|unique:buses,busNumber',
        	'capacity'=>'required|integer',
        	'status'=>'required|in:active,inactive,maintance',
           
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }


        $bus =  Bus::create([
            'uuid'=> Str::uuid(),
            'agency_id' => $request->agency_id,
            'driver_id'=> $request->driver_id,
            'route_id'=>$request->route_id,
            'busNumber'=>$request->busNumber,
            'capacity'=>$request->capacity,
            'status'=>$request->status,
            'is_insured' => 0
        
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
        $Bus = Bus::findOrFail($request->id) ;
        return response()->json([$Bus]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        //
        $Bus = Bus::findOrFail($request->id) ;
        $validator = Validator::make($request->all(), [
            'agency_id' => 'required|exists:agencies,id',
            'driver_id' => 'required|exists:drivers,id',
            'route_id' => 'required|exists:routes,id',
        	'busNumber'=>'required|string|unique:buses,busNumber,'.$Bus->id,
        	'capacity'=>'required|integer',
        	'status'=>'required|in:active,inactive,maintance',
        	
      

            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }
    

       if(!$Bus){
        return $this->apiResponse(null, false, 'Not Found This Bus', 409);

       }

            $data = [
                'uuid'=> Str::uuid(),
                'agency_id' => $request->agency_id,
                'driver_id'=> $request->driver_id,
                'route_id'=>$request->route_id,
                'busNumber'=>$request->busNumber,
                'capacity'=>$request->capacity,
                'status'=>$request->status,
                'lastMaintanceDate'=>$request->lastMaintanceDate,
                'NextMaintanceDate'=>$request->NextMaintanceDate,
                'is_insured' => 0
    
            ];
            $Bus->update($data);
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
        $Bus = Bus::findOrFail($request->id) ;
        $Bus->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }
    //
    public function NumberBusesTotal(Request $request)
    {
        $bus = Bus::all()->count(); 
        return $bus ;

    }
    //
    public function ActiveBuses(Request $request)
    {
        $bus = Bus::where('status','active')->get()->count(); 
        return $bus ;

    }
    //
    public function GetInfoByBusNumber(Request $request)
    {
       
        $bus = Bus::where('busNumber',$request->busNumber)->first(); 
        return new BusResource($bus);
           
    }
    //
   


    public function getBusesByRouteName(Request $request)
    {
        // إيجاد المسار مباشرة حسب الاسم
        $route = Route::where('RouteName', $request->RouteName)->first();

        if (!$route) {
            return response()->json([
                'message' => 'Route not found'
            ], 404);
        }

        // جلب الباصات المرتبطة بالمسار
        $buses = Bus::where('route_id', $route->id)->get();

        return response()->json([
            'route_name' => $route->RouteName,
            'count' => $buses->count(),
            'buses' => $buses
        ]);
    }



}
