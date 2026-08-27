<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GeocodeController extends Controller
{
    //

    public function getRegion(Request $request)
{
    // 1️⃣ Validation
    $request->validate([
        'lat' => 'required|numeric',
        'lng' => 'required|numeric'
    ]);

    $lat = $request->input('lat');
    $lng = $request->input('lng');

    // 2️⃣ Send request to Nominatim
    $response = Http::withOptions([
        'verify' => config('services.nominatim.verify_ssl')
    ])->withHeaders([
        'User-Agent' => 'BusTrackingApp/1.0 (contact: your-email@gmail.com)',
        'Accept' => 'application/json'
    ])->get('https://nominatim.openstreetmap.org/reverse', [
        'lat' => $lat,
        'lon' => $lng,
        'format' => 'jsonv2'
    ]);

    // 3️⃣ Handle errors
    if ($response->failed()) {
        return response()->json([
            'message' => 'Reverse Geocoding service error',
            'status' => $response->status()
        ], 500);
    }

    $data = $response->json();

    if (empty($data) || !isset($data['display_name'])) {
        return response()->json([
            'message' => 'Location not found'
        ], 404);
    }

    // 4️⃣ Return result
    return response()->json([
        'lat' => (float) $data['lat'],
        'lng' => (float) $data['lon'],
        'display_name' => $data['display_name']
    ]);
}



public function getCoordinates(Request $request)
{
    $request->validate([
        'query' => 'required|string|min:2'
    ]);

    $query = trim($request->input('query'));

    // إحداثيات مستطيل يحيط بمدينة حمص (تقريبياً)
    // [الشرق الأقصى, الشمال الأقصى, الغرب الأقصى, الجنوب الأقصى]
    $homsViewbox = '36.65,34.78,36.78,34.68';

    $response = Http::withOptions([
        'verify' => config('services.nominatim.verify_ssl')
    ])->withHeaders([
        'User-Agent' => 'BusTrackingApp/1.0',
        'Accept' => 'application/json'
    ])->get('https://nominatim.openstreetmap.org/search', [
        'q'              => $query,
        'format'         => 'jsonv2',
        'addressdetails' => 1,
        'limit'          => 5,
        'countrycodes'   => 'sy',        // حصر البحث في سوريا أولاً
        'viewbox'        => $homsViewbox, // تحديد منطقة حمص
        'bounded'        => 1            // 👈 ضروري جداً لإجبار النتائج أن تكون داخل حمص فقط
    ]);

    if ($response->failed()) {
        return response()->json(['message' => 'Geocoding service error'], 500);
    }

    $data = $response->json();

    if (empty($data)) {
        return response()->json(['message' => 'Location not found in Homs'], 404);
    }

    $suggestions = array_map(function($item) {
        return [
            'lat'          => (float) $item['lat'],
            'lng'          => (float) $item['lon'],
            'display_name' => $item['display_name']
        ];
    }, $data);

    return response()->json($suggestions);
}

}
    



