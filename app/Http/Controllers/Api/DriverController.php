<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Driver ;
use Illuminate\Support\Str ;
use Illuminate\Support\Facades\Validator;

class DriverController extends Controller
{
    public function getAvailableDrivers()
{
    // جلب السائقين الغير مرتبطين بأي باص
    $drivers = Driver::whereDoesntHave('bus')->get();
    
    return response()->json($drivers);
}

    public function topBottomDrivers()
    {
        $drivers = Driver::withAvg('ratings', 'rate')
            ->withCount([
                'driverComplaints',
                'ratings'
            ])
            ->whereHas('ratings')
            ->having('ratings_count', '>=', 3)
            ->get();
    
        // حساب السكور
        $drivers = $drivers->map(function ($driver) {
    
            $avg = $driver->ratings_avg_rate ?? 0;
            $complaints = $driver->driver_complaints_count ?? 0;
            $ratingsCount = $driver->ratings_count ?? 0;
    
            $driver->score = round(
                ($avg * log($ratingsCount + 1))
                - ($complaints * 0.5),
                2
            );
    
            return $driver;
        });
    
        // ترتيب من الأعلى للأقل
        $sortedDrivers = $drivers
            ->sortByDesc('score')
            ->values();
    
        // أفضل 3
        $bestDrivers = $sortedDrivers->take(3);
    
        // أسوأ 3
        $worstDrivers = $sortedDrivers
            ->slice(-3) // آخر ثلاثة
            ->sortBy('score') // من الأسوأ للأفضل
            ->values();
    
        return response()->json([
            'best_drivers' => $bestDrivers,
            'worst_drivers' => $worstDrivers,
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $driver = Driver::all() ;
        return response()->json([$driver]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'DriverName' => 'required|string|min:3|max:255',
        'email' => 'required|email|unique:drivers,email',
        'phone' => 'required|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:8|max:20',
        'age' => 'required|integer|min:1|max:120',
        'EmploymentDate' => 'required|date',
        'LicenseNumber' => 'required|integer|unique:drivers',
        'YearOfExperience' => 'required|integer',
        'status' => 'required|in:active,inactive,vacation',
        'rate' => 'nullable|integer|min:1|max:5',
        'text' => 'nullable|string',
        'type' => 'required|in:essential,backup'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422);
    }

    // ✅ أضف هذا الكود لحفظ السائق
    $driver = Driver::create([
        'uuid' => Str::uuid(),
        'DriverName' => $request->DriverName,
        'email' => $request->email,
        'age' => $request->age,
        'phone' => $request->phone,
        'EmploymentDate' => $request->EmploymentDate,
        'LicenseNumber' => $request->LicenseNumber,
        'YearOfExperience' => $request->YearOfExperience,
        'status' => $request->status,
        'rate' => $request->rate ?? 5,
        'text' => $request->text,
        'type' => $request->type
    ]);

    return response()->json([
        'message' => 'Created successfully',
        'driver' => $driver
    ]);
}
    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        //
        $driver = Driver::findOrFail($request->id) ;
        return response()->json([$driver]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        //
        $driver = Driver::findOrFail($request->id) ;
        $validator = Validator::make($request->all(), [
            'DriverName'=> 'required|string|min:3|max:255',
            'email'=> 'required|email',
            'phone'=> 'required|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:8|max:20',
            'age'=> 'required|integer|min:1|max:120',
            'EmploymentDate'=>'required|date',
            'LicenseNumber'=>'required|integer|unique:drivers,LicenseNumber,'.$driver->id,
            'YearOfExperience'=>'required|integer',
            'status'=>'required|in:active,inactive,vacation',
            'rate'=>'integer|min:1,max:5',
            'text'	=>'string',
            'type' =>'required|in:essential,backup'

            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

       if(!$driver){
        return $this->apiResponse(null, false, 'Not Found This Driver', 409);

       }

            $data = [
                'uuid'=> Str::uuid(),
                'DriverName' => $request->DriverName,
                'email'=> $request->email,
                'age'=> $request->age,
                'phone' => $request->phone,
                'EmploymentDate' => $request->EmploymentDate,
                'LicenseNumber'=> $request->LicenseNumber,
                'YearOfExperience'=> $request->YearOfExperience,
                'status'=> $request->status,     
                'rate'=> ($request->rate)?$request->rate:1,
                'text'=> $request->text,
                'type'=>$request->type
    
            ];
            $driver->update($data);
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
        $driver = Driver::findOrFail($request->id) ;
        $driver->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }
}
