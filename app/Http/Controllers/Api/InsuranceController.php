<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Insurance ;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str ;
use Carbon\Carbon ;


class InsuranceController extends Controller
{
    //
     /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $Insurances = Insurance::all() ;
         foreach($Insurances as $Insurance){
            $Insurance->checkExpiration() ;

         }
        
        return response()->json([$Insurances]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validator = Validator::make($request->all(), [
        'bus_id' => 'required|exists:buses,id',
        'insuranceProvider' => 'required|string|min:3|max:255',
        'policyNumber' => 'required|integer' ,
        'coverageType' => 'required|string|in:liability,full,partial',
        'premuimAmount' =>'required|numeric|regex:/^\d{1,6}(\.\d{1,2})?$/',
        'startDate' => 'required|date' ,
        'duration_months' => 'required|integer|in:1,3,6,9,12' ,
        'text' => 'required|string'
       
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        
        $expireDate = Carbon::parse($request->startDate)->addMonths($request->duration_months) ;

        $Insurance = Insurance::create([
            'uuid'=> Str::uuid(),
            'bus_id' => $request->bus_id,
            'insuranceProvider'=> $request->insuranceProvider,
            'policyNumber' => $request->policyNumber,
            'coverageType' => $request->coverageType,
            'premuimAmount' => $request->premuimAmount,
            'startDate' => $request->startDate,
            'ExpireDate' => $expireDate,
            'status' => 'pending',
            'text' => $request->text,
        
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
        $Insurance = Insurance::findOrFail($request->bus_id) ;
        $Insurance->checkExpiration() ;
       
        return response()->json([$Insurance]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        //
        $Insurance = Insurance::findOrFail($request->id) ;
        $validator = Validator::make($request->all(), [
            'bus_id' => 'required|exists:buses,id',
            'insuranceProvider' => 'required|string|min:3|max:255',
            'policyNumber' => 'required|integer' ,
            'coverageType' => 'required|string|in:liability,full,partial',
            'premuimAmount' =>'required|numeric|regex:/^\d{1,6}(\.\d{1,2})?$/',
            'startDate' => 'required|date' ,
            'duration_months' => 'required|integer|in:1,3,6,9,12' ,
            'status' => 'required|string|in:active,expired,pending' ,
            'text' => 'required|string'
           
            ]);
    
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

       if(!$Insurance){
        return $this->apiResponse(null, false, 'Not Found This Insurance', 409);

       }

       $expireDate = Carbon::parse($request->startDate)->addMonths($request->duration_months) ;

            $data = [
                'uuid'=> Str::uuid(),
                'bus_id' => $request->bus_id,
                'insuranceProvider'=> $request->insuranceProvider,
                'policyNumber' => $request->policyNumber,
                'coverageType' => $request->coverageType,
                'premuimAmount' => $request->premuimAmount ,
                'startDate' => $request->startDate,
                'ExpireDate' => $expireDate,
                'status' => $request->status,
                'text' => $request->text,
    
            ];

            $Insurance->update($data);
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
        $Insurance = Insurance::findOrFail($request->id) ;
        $Insurance->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }
}
