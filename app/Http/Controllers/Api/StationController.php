<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Station ;
use Illuminate\Support\Str ;
use Illuminate\Support\Facades\Validator;

class StationController extends Controller
{
    public function store(Request $request)
    {
        //
        $request->validate([
        'StationName'=> 'required|string|min:3|max:255',
        'Latitude'=>  'required|string',
        'Longitude' => 'required|string',

        ]);

        $station = Station::create([
            'uuid'=> Str::uuid(),
            'StationName' => $request->StationName,
            'Latitude'=> $request->Latitude,
            'Longitude' =>$request->Longitude,


        ]);
        return response()->json([
            'message' => 'Created successfully '
        ]);
    }




    public function update(Request $request)
    {

        //
        $station = Station::findOrFail($request->id) ;

        $validator = Validator::make($request->all(), [
            'StationName' => 'required|string|min:3|max:255',
            'Latitude'=>  'required|string',
             'Longitude' => 'required|string',            ]);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }


       if(!$station){
        return $this->apiResponse(null, false, 'Not Found This Station', 409);

       }

            $data = [
                'uuid'=> Str::uuid(),
                'StationName' => $request->StationName,
                'Latitude'=> $request->Latitude,
                'Longitude' =>$request->Longitude,

            ];
            $station->update($data);
            return response()->json([
                'message' => 'Updated successfully '
            ]);


    }


    public function destroy(Request $request)
    {
        //
        $station = Station::findOrFail($request->id) ;
        $station->delete() ;
        return response()->json([
            'message' => 'Deleted successfully '
        ]);


    }

    public function index()
     {

        $stations = Station::all() ;
        return response()->json($stations) ;
    }


    public function show(Request $request)
    {
        $request->validate([
            'StationName' => 'required|string'
        ]);

        $station = Station::with('routes')
    ->where('StationName', 'like', '%' . $request->StationName . '%')
    ->first();

        if (!$station) {
            return response()->json([
                'success' => false,
                'message' => 'Station not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'station' => $station->StationName,
            'routes' => $station->routes
        ]);
    }
    public function smartRoute(Request $request)
    {
        $request->validate([
            'user_latitude' => 'required|numeric',
            'user_longitude' => 'required|numeric',
            'dest_latitude' => 'required|numeric',
            'dest_longitude' => 'required|numeric'
        ]);

        $userLat = (float) $request->user_latitude;
        $userLng = (float) $request->user_longitude;
        $destLat = (float) $request->dest_latitude;
        $destLng = (float) $request->dest_longitude;

        $userStations = $this->getNearestStations($userLat, $userLng, 10);
        $destStations = $this->getNearestStations($destLat, $destLng, 10);

        if ($userStations->isEmpty() || $destStations->isEmpty()) {
            return response()->json(['message' => 'لا توجد محطات قريبة'], 404);
        }

        $results = [];

        $routes = DB::table('route_stations as rs')
            ->join('bus_station_logs as bl', 'rs.station_id', '=', 'bl.station_id')
            ->select('rs.route_id', 'bl.direction')
            ->distinct()
            ->get();

        foreach ($routes as $routeDir) {

            $routeId = $routeDir->route_id;
            $direction = $routeDir->direction;

            $stations = DB::table('route_stations as rs')
                ->join('stations as s', 'rs.station_id', '=', 's.id')
                ->join('bus_station_logs as bl', 'rs.station_id', '=', 'bl.station_id')
                ->where('rs.route_id', $routeId)
                ->where('bl.direction', $direction)
                ->select(
                    's.id as station_id',
                    's.StationName',
                    's.Latitude',
                    's.Longitude',
                    'rs.stopOrder',
                    'rs.time_to_next'
                )
                ->orderBy('rs.stopOrder')
                ->get();

            if ($stations->count() < 2) continue;

            $boardingStation = null;
            $dropStation = null;

            foreach ($userStations as $userCandidate) {

                $userInRoute = $stations->firstWhere('station_id', $userCandidate->id);
                if (!$userInRoute) continue;

                foreach ($destStations as $destCandidate) {

                    $destInRoute = $stations->firstWhere('station_id', $destCandidate->id);
                    if (!$destInRoute) continue;

                    if ($userInRoute->stopOrder >= $destInRoute->stopOrder) continue;

                    $boardingStation = $userInRoute;
                    $dropStation = $destInRoute;

                    break 2;
                }
            }

            if (!$boardingStation || !$dropStation) continue;

            // ✅ استخدام OpenRouteService بدل OSRM
           $response = Http::withHeaders([
               'Authorization' => env('ORS_API_KEY'),
               'Content-Type' => 'application/json'
                 ])->timeout(30) // تحديد المهلة بالثواني
                 ->post('https://api.openrouteservice.org/v2/directions/foot-walking', [
                "coordinates" => [
                [$userLng, $userLat],
                [$boardingStation->Longitude, $boardingStation->Latitude]
      ]
  ]);


            if ($response->failed()) continue;

            $data = $response->json();

            $walkDistance = $data['routes'][0]['summary']['distance'] / 1000;
            $walkTime = $data['routes'][0]['summary']['duration'] / 60;

            // بناء graph
            $graph = [];

            foreach ($stations as $i => $station) {
                if (!isset($stations[$i + 1])) break;

                $next = $stations[$i + 1];

                $graph[$station->station_id][] = [
                    'to' => $next->station_id,
                    'cost' => (float) ($station->time_to_next ?? 1)
                ];
            }

            $result = $this->dijkstra($graph, $boardingStation->station_id, $dropStation->station_id);

            if (!$result || empty($result['path'])) continue;

            $names = DB::table('stations')
                ->whereIn('id', $result['path'])
                ->pluck('StationName', 'id');

            $pathNames = array_map(function ($id) use ($names) {
                return $this->cleanStationName($names[$id] ?? $id);
            }, $result['path']);

            $routeName = DB::table('routes')
                ->where('id', $routeId)
                ->value('RouteName');

            $results[] = [
                "route" => $routeName . " - " . $direction,
                "محطة_الصعود" => [
                    "id" => $boardingStation->station_id,
                    "name" => $this->cleanStationName($boardingStation->StationName),
                    "distance_km" => round($walkDistance, 2),
                    "walk_time" => $walkTime
                ],
                "محطة_النزول" => [
                    "id" => $dropStation->station_id,
                    "name" => $this->cleanStationName($dropStation->StationName)
                ],
                "path" => $pathNames
            ];
        }

        $sorted = collect($results)
            ->sortBy('محطة_الصعود.walk_time')
            ->take(3)
            ->values()
            ->map(function ($item) {
                $item['محطة_الصعود']['walk_time'] = $this->formatTime($item['محطة_الصعود']['walk_time']);
                return $item;
            });

        return response()->json([
            "best_routes" => $sorted
        ]);
    }

/*     private function cleanStationName($name)
    {
        $name = trim($name);

        if (mb_substr($name, -1) === 'ذ') {
            return mb_substr($name, 0, -1);
        }

        if (mb_substr($name, -2) === 'أي') {
            return mb_substr($name, 0, -2);
        }

        return $name;
    } */
   private function cleanStationName($name)
{
    $name = trim($name);

    // 1. إزالة البادئة (في البداية)
    // "ذ" متبوعة بمسافة اختيارية
    if (mb_substr($name, 0, 1) === 'ذ') {
        $name = mb_substr($name, 1);
    }
    // "اي" أو "أي" في البداية (مع مسافة اختيارية بعدها)
    if (mb_substr($name, 0, 2) === 'اي'||  mb_substr($name, 0, 2) === 'أي') {
        $name = mb_substr($name, 2);
    }

    // إعادة التنظيف من المسافات الزائدة بعد الإزالة
    $name = trim($name);

    // 2. إزالة اللاحقة (في النهاية)
    // إذا انتهى بـ " ذ" (مسافة ثم ذ) أو " ذ" بدون مسافة؟
    // حسب البيانات قد يكون "اسم ذ" أو "اسم ذ" مع مسافة قبلها
    if (mb_substr($name, -2) === ' ذ') {
        $name = mb_substr($name, 0, -2);
    } elseif (mb_substr($name, -1) === 'ذ') {
        $name = mb_substr($name, 0, -1);
    }

    // اي / أي في النهاية
    if (mb_substr($name, -3) === ' اي') {  // مسافة ثم اي
        $name = mb_substr($name, 0, -3);
    } elseif (mb_substr($name, -2) === 'اي' || mb_substr($name, -2) === 'أي') {
        $name = mb_substr($name, 0, -2);
    }

    return trim($name);
}

    private function getNearestStations($lat, $lng, $limit = 10)
    {
        return DB::table('stations')
            ->selectRaw("
                *,
                (6371 * ACOS(
                    COS(RADIANS(?)) * COS(RADIANS(Latitude))
                    * COS(RADIANS(Longitude) - RADIANS(?))
                    + SIN(RADIANS(?)) * SIN(RADIANS(Latitude))
                )) AS distance
            ", [$lat, $lng, $lat])
            ->orderBy('distance')
            ->limit($limit)
            ->get();
    }

    private function formatTime($minutes)
    {
        $minutes = (int) round($minutes);
        $h = floor($minutes / 60);
        $m = $minutes % 60;

        return $h > 0 ? "$h ساعة و $m دقيقة" : "$m دقيقة";
    }

    private function dijkstra($graph, $start, $end)
    {
        $dist = [];
        $prev = [];
        $queue = [];

        foreach ($graph as $node => $edges) {
            $dist[$node] = INF;
            $prev[$node] = null;
            $queue[$node] = true;
        }

        $dist[$start] = 0;

        while (!empty($queue)) {
            $u = array_reduce(array_keys($queue), function ($carry, $item) use ($dist) {
                return ($carry === null || $dist[$item] < $dist[$carry]) ? $item : $carry;
            });

            if ($u == $end) break;

            unset($queue[$u]);

            if (!isset($graph[$u])) continue;

            foreach ($graph[$u] as $edge) {
                $alt = $dist[$u] + $edge['cost'];

                if ($alt < ($dist[$edge['to']] ?? INF)) {
                    $dist[$edge['to']] = $alt;
                    $prev[$edge['to']] = $u;
                    $queue[$edge['to']] = true;
                }
            }
        }

        $path = [];
        $u = $end;

        while ($u !== null) {
            array_unshift($path, $u);
            $u = $prev[$u];
        }

        return [
            'path' => $path,
            'time' => $dist[$end] ?? 0
        ];
    }
}
