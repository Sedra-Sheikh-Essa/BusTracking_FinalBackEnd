<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use App\Models\Rating;
use App\Models\Driver;
use App\Models\User;

class RatingController extends Controller
{
    public function RatingForDriver(Request $request)
    {
        $driver = Driver::where('DriverName', $request->DriverName)->first();
        if (!$driver) {
            return response()->json([
                'message' => 'السائق غير موجود ',
            ], 404);
        }
        
        $rate = Rating::where('type', 'driver')
            ->where('driver_id', $driver->id)
            ->get();
            
        if ($rate->isEmpty()) {
            return response()->json([
                'message' => 'لم يتم تقييم هذا السائق من قبل أي مستخدم'
            ]);
        }
        
        $avgRate = round($rate->avg('rate'), 2);

        return response()->json([
            'Driver' => $request->DriverName,
            'avg_rating' => $avgRate,
            'rating_count' => $rate->count(),
        ]);
    }

    public function index()
    {
        // ✅ تحميل العلاقات مع المستخدم والسائق
        $ratings = Rating::with(['user', 'driver'])->get();
        
        return response()->json([
            'data' => $ratings
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'rate'       => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string',
            'type'       => 'required|in:app,driver',
            'driver_id'  => 'nullable|exists:drivers,id',
        ]);

        // تحقق إضافي حسب نوع التقييم
        if ($request->type === 'driver' && !$request->driver_id) {
            return response()->json([
                'error' => 'driver_id مطلوب عند اختيار نوع driver'
            ], 422);
        }

        if ($request->type === 'app' && $request->driver_id) {
            return response()->json([
                'error' => 'لا يجب إرسال driver_id عندما يكون النوع app'
            ], 422);
        }

        $user_id = $user->id;

        $rating = Rating::create([
            'uuid' => Str::uuid(),
            'rate' => $request->rate,
            'comment' => $request->comment,
            'type' => $request->type,
            'user_id' => $user_id,
            'driver_id' => $request->type === 'driver' ? $request->driver_id : null,
        ]);

        // ✅ تحميل العلاقات بعد الإنشاء
        $rating->load(['user', 'driver']);

        return response()->json([
            'message' => 'تم إضافة التقييم بنجاح',
            'data' => $rating
        ], 201);
    }

    public function destroy(Request $request)
    {
        $rating = Rating::findOrFail($request->id);
        $rating->delete();
        
        return response()->json([
            'message' => 'Deleted successfully'
        ]);
    }
    public function RatingForApp(Request $request)
    {
        $rate = Rating::where('type','app')->get();
        if ($rate->isEmpty()) {
            return response()->json([
                'message' => 'لم يتم تقييم التطبيق من قبل أي مستخدم'
            ]);
        }
        
        $avgRate = round($rate->avg('rate'), 2);

        return response()->json([
            'avg_rating' => $avgRate,
            'rating_count' => $rate->count(),
        ]);

    }
}