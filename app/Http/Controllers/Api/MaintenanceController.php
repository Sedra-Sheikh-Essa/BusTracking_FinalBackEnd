<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Maintenance ;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str ;

class MaintenanceController extends Controller
{
    //
     /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $Maintenance = Maintenance::all() ;
        return response()->json([$Maintenance]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), [
            'bus_id' => 'required|exists:buses,id',
            'maintenanceType' => 'required|string|in:periodic,daily,heavy',
            'description' => 'required|string|min:3' ,
            'lastMaintanceDate' => 'required|date',
            'NextMaintanceDate' => 'required|date' ,
         
            ]);
    

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        if($request->maintenanceType ='daily')
        {
            $NextMaintanceDate = \Carbon\Carbon::parse($request->lastMaintanceDate)->addDay() ;
        }else
        {
            $NextMaintanceDate = $request->NextMaintanceDate ;
        }
       

        $Maintenance = Maintenance::create([
            'uuid'=> Str::uuid(),
            'bus_id' => $request->bus_id,
            'maintenanceType'=> $request->maintenanceType  ,
            'description' => $request->description,
            'lastMaintanceDate' => $request->lastMaintanceDate,
            'NextMaintanceDate' => $NextMaintanceDate

       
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
        $Maintenance = Maintenance::findOrFail($request->bus_id) ;
        return response()->json([$Maintenance]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        //
        $Maintenance = Maintenance::findOrFail($request->id) ;

        $validator = Validator::make($request->all(), [
            'bus_id' => 'required|exists:buses,id',
            'maintenanceType' => 'required|string|in:periodic,daily,heavy',
            'description' => 'required|string|min:3' ,
            'lastMaintanceDate' => 'required|date',
            'NextMaintanceDate' => 'required|date' ,
         
            ]);
    
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

       if(!$Maintenance){
        return $this->apiResponse(null, false, 'Not Found This Maintenance', 409);

       }

            $data = [
                'uuid'=> Str::uuid(),
                'bus_id' => $request->bus_id,
                'maintenanceType'=> $request->maintenanceType,
                'description' => $request->description,
                'lastMaintanceDate' => $request->lastMaintanceDate,
                'NextMaintanceDate' => $request->NextMaintanceDate,
    
            ];

            $Maintenance->update($data);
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
        $Maintenance = Maintenance::findOrFail($request->id) ;
        $Maintenance->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }
}
