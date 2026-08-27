<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Station;
use App\Models\BusStationLog;
use App\Models\Route;

class RouteService
{
    private $colors = [
        '#FF0000',
        '#007BFF',
        '#28A745',
        '#FFC107',
        '#6F42C1',
        '#20C997'
    ];

    // =========================
    private function resolveKmlByRoute($routeId, $direction): string
    {
        $map = [
             1 => [
                'ذهاب'  => 'تطبيق مدينة ذهاب.kml',
                'إياب' => 'تطبيق مدينة إياب.kml',
            ],
            2 => [
                'ذهاب'  => 'تطبيق مباشر ذهاب.kml',
                'إياب' => 'تطبييق مباشر إياب.kml',
            ],
            3 => [
                'ذهاب'  => 'تطبيق ادخار ذهاب.kml',
                'إياب' => 'تطبيق ادخار اياب.kml',
            ],
        ];


        if (!isset($map[$routeId][$direction])) {
            throw new \Exception("KML mapping not found");
        }

        return $map[$routeId][$direction];
    }

    // =========================
   private function getRouteData($fileName)
{
    return Cache::rememberForever("route_" . $fileName, function () use ($fileName) {

        $path = storage_path("app/imports/" . $fileName);

        if (!file_exists($path)) {
            throw new \Exception("KML file not found");
        }

        $xml = simplexml_load_file($path);

        if (!$xml) {
            throw new \Exception("Invalid KML");
        }

        // دعم namespace الخاص بملفات Google KML
        $xml->registerXPathNamespace(
            'kml',
            'http://www.opengis.net/kml/2.2'
        );

        $coords = [];

        // يقرأ كل LineString داخل كل Folder
        $lines = $xml->xpath('//kml:LineString/kml:coordinates');

        foreach ($lines as $line) {

            $raw = trim((string)$line);

            $points = preg_split('/\s+/', $raw);

            foreach ($points as $p) {

                if (!$p) continue;

                $parts = explode(',', $p);

                if (count($parts) >= 2) {

                    // KML = lon,lat,alt
                    $lon = (float)$parts[0];
                    $lat = (float)$parts[1];

                    $coords[] = [
                        $lat,
                        $lon
                    ];
                }
            }
        }

        return [
            'coords' => $coords
        ];
    });
}
    private function findClosestIndex($route, $point)
    {
        $minDist = PHP_FLOAT_MAX;
        $index = 0;

        foreach ($route as $i => $coord) {

            $dist = pow($coord[0] - $point[0], 2) +
                    pow($coord[1] - $point[1], 2);

            if ($dist < $minDist) {
                $minDist = $dist;
                $index = $i;
              }
        }

        return $index;
    }

    // =========================================================
    // 🔥 SEGMENT (HYBRID FINAL)
    // =========================================================
    public function getSegmentPolyline($stationAId, $stationBId)
    {
        $fromStations = BusStationLog::where('station_id', $stationAId)->get();
        $toStations   = BusStationLog::where('station_id', $stationBId)->get();

        $results = [];

        foreach ($fromStations as $from) {
            foreach ($toStations as $to) {

                if ($from->route_id == $to->route_id && $from->direction == $to->direction) {

                    // =========================
                    // 🔥 1) ترتيب المحطات الصحيح من route_stations
                    // =========================
                    $stations = DB::table('route_stations')
                        ->where('route_id', $from->route_id)
                        ->orderBy('stopOrder')
                        ->pluck('station_id')
                        ->unique()
                        ->values()
                        ->toArray();

                    $indexA = array_search($stationAId, $stations);
                    $indexB = array_search($stationBId, $stations);

                    if ($indexA === false || $indexB === false) {
                        continue;
                    }

                    $startStationId = $stations[min($indexA, $indexB)];
                    $endStationId   = $stations[max($indexA, $indexB)];

                    // =========================
                    // 🔥 2) إحداثيات المحطات
                    // =========================
                    $stationA = Station::find($startStationId);
                    $stationB = Station::find($endStationId);

                    if (!$stationA || !$stationB) {
                        continue;
                    }

                    $pointA = [(float)$stationA->Latitude, (float)$stationA->Longitude];
                    $pointB = [(float)$stationB->Latitude, (float)$stationB->Longitude];

                    // =========================
                    // 🔥 3) تحميل KML
                    // =========================
                    $fileName = $this->resolveKmlByRoute($from->route_id, $from->direction);
                    $data = $this->getRouteData($fileName);
                    $route = $data['coords'];

                    // =========================
                    // 🔥 4) تحديد مكانهم على KML
                    // =========================
                    $iA = $this->findClosestIndex($route, $pointA);
                    $iB = $this->findClosestIndex($route, $pointB);

                    // =========================
                    // 🔥 5) قص المسار
                    // =========================
                    $start = min($iA, $iB);
                    $end   = max($iA, $iB);

                    $segment = array_slice($route, $start, $end - $start + 1);

                    // =========================
                    // 🔥 6) حذف التكرار
                    // =========================
                    $clean = [];
                    $seen = [];

                    foreach ($segment as $p) {
                        $key = $p[0] . '_' . $p[1];

                        if (!isset($seen[$key])) {
                            $clean[] = [
                                (float)$p[0],
                                (float)$p[1]
                            ];
                            $seen[$key] = true;
                        }
                    }

                    if (count($clean) < 2) {
                        continue;
                    }

                    $routeName = Route::where('id', $from->route_id)->value('RouteName');

                    $results[] = [
                        'route_id'   => $from->route_id,
                        'route_name' => $routeName ?? 'Unknown Route',
                        'direction'  => $from->direction,
                        'coords'     => array_values($clean),
                    ];
                }
            }
        }

        if (empty($results)) {
            throw new \Exception("No routes found");
        }

        // =========================
        // 🔥 إزالة التكرار
        // =========================
        $results = collect($results)
            ->unique(fn($r) => $r['route_id'] . '_' . $r['direction'])
            ->values()
            ->toArray();

        // =========================
        // 🔥 ألوان
        // =========================
        foreach ($results as $i => &$route) {
            $route['color'] = $this->colors[$i % count($this->colors)];
        }

        return $results;
    }

    // =========================================================
    public function getFullPolyline($routeId, $direction)
    {
        $fileName = $this->resolveKmlByRoute($routeId, $direction);
        $data = $this->getRouteData($fileName);

        return [
            'route_id'   => $routeId,
            'route_name' => Route::where('id', $routeId)->value('RouteName'),
            'direction'  => $direction,
            'coords'     => $data['coords'],
            'color'      => $this->colors[$routeId % count($this->colors)]
        ];
    }
}
