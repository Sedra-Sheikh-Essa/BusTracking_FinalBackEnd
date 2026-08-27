<?php

namespace App\Services;

use App\Models\BusStationLog;
use App\Models\Station;
use Illuminate\Support\Facades\DB;
use App\Models\BusTracking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Redis; 

class TrackFullService
{

    protected array $kmlCache = [];
    protected array $segmentTimeCache = [];

    public function getKmlFile($routeId, $direction)
    {
        $directionMap = [
            'ذهاب'     => 'forward',
            'إياب'     => 'backward',
            'اياب'     => 'backward',
            'forward'  => 'forward',
            'backward' => 'backward',
        ];

        if (isset($directionMap[$direction])) {
            $direction = $directionMap[$direction];
        }

        $files = [
            1 => [
                'forward'  => 'مدينة ذهاب (2).kml',
                'backward' => 'مدينة إياب (2).kml',
            ],
            2 => [
                'forward'  => 'مباشر ذهاب (2).kml',
                'backward' => 'مباشر إياب.kml',
            ],
            3 => [
                'forward'  => 'ادخار ذهاب.kml',
                'backward' => 'ادخار اياب.kml',
            ],
        ];

        return $files[$routeId][$direction] ?? null;
    }

    public function getPolylineFromKmlFile(string $file): array
    {
        if (isset($this->kmlCache[$file])) {
            return $this->kmlCache[$file];
        }

        $path = storage_path("app/imports/{$file}");

        if (!file_exists($path)) {
            return [];
        }

        $raw = file_get_contents($path);

        libxml_use_internal_errors(true);

        $dom = new \DOMDocument();
        $dom->loadXML($raw);

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('kml', 'http://www.opengis.net/kml/2.2');

        $nodes = $xpath->query('//kml:LineString/kml:coordinates');

        $allPoints = [];

        foreach ($nodes as $node) {
            $text   = trim($node->nodeValue);
            $text   = preg_replace('/\s+/', ' ', $text);
            $coords = explode(' ', $text);

            $segmentPoints = [];

            foreach ($coords as $coord) {
                $coord = trim($coord);
                if (empty($coord)) continue;

                $parts = explode(',', $coord);
                if (count($parts) < 2) continue;

                $segmentPoints[] = [
                    'lat' => (float) $parts[1],
                    'lon' => (float) $parts[0],
                ];
            }

            if (empty($segmentPoints)) continue;

            if (!empty($allPoints)) {
                $lastPoint  = end($allPoints);
                $firstPoint = $segmentPoints[0];

                $dist = $this->haversine($lastPoint, $firstPoint);

                if ($dist > 100) {
                    continue;
                }

                if ($dist < 5) {
                    array_shift($segmentPoints);
                }
            }

            $allPoints = array_merge($allPoints, $segmentPoints);
        }

        return $this->kmlCache[$file] = $allPoints;
    }

    public function findClosestPointIndex(array $polyline, array $pos): int
    {
        $minDist = PHP_FLOAT_MAX;
        $bestIdx = 0;

        foreach ($polyline as $i => $p) {
            $d = $this->haversineDistance($pos['lat'], $pos['lon'], $p['lat'], $p['lon']);
            if ($d < $minDist) {
                $minDist = $d;
                $bestIdx = $i;
            }
        }

        return $bestIdx;
    }


    public function haversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $R    = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2 +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) ** 2;

        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function moveAlongPolyline(array $polyline, int $segmentIndex, float $progress, float $distance): array
    {
        $idx  = $segmentIndex;
        $prog = $progress;

        while ($distance > 0 && $idx < count($polyline) - 1) {

            $p1 = $polyline[$idx];
            $p2 = $polyline[$idx + 1];

            $segDist   = $this->haversineDistance($p1['lat'], $p1['lon'], $p2['lat'], $p2['lon']);
            $remaining = $segDist * (1 - $prog);

            if ($distance >= $remaining) {
                $distance -= $remaining;
                $idx++;
                $prog = 0.0;
            } else {
                $prog += $distance / $segDist;
                $distance = 0;
            }
        }

        $p1 = $polyline[$idx];
        if ($idx < count($polyline) - 1) {
            $p2  = $polyline[$idx + 1];
            $lat = $p1['lat'] + ($p2['lat'] - $p1['lat']) * $prog;
            $lon = $p1['lon'] + ($p2['lon'] - $p1['lon']) * $prog;
        } else {
            $lat = $p1['lat'];
            $lon = $p1['lon'];
        }

        return [
            'lat'           => $lat,
            'lon'           => $lon,
            'segment_index' => $idx,
            'progress'      => $prog,
        ];
    }

    public function calculateRemainingDistanceWithProgress(array $polyline, int $segmentIndex, float $progress, int $targetIndex): float
    {
        $dist = 0;

        if ($segmentIndex < $targetIndex) {

            $p1      = $polyline[$segmentIndex];
            $p2      = $polyline[$segmentIndex + 1];
            $segDist = $this->haversine($p1, $p2);
            $dist   += $segDist * (1 - $progress);

            for ($i = $segmentIndex + 1; $i < $targetIndex; $i++) {
                if (!isset($polyline[$i + 1])) break;
                $p1      = $polyline[$i];
                $p2      = $polyline[$i + 1];
                $dist   += $this->haversine($p1, $p2);
            }

        } else {
            return 0;
        }

        return $dist;
    }


       /*
    ====================================
    FORMAT DURATION
    ====================================
    */

    public function formatDurationToMinSec($seconds): string
    {
        $seconds = (int) max(0, $seconds);
        $m       = intdiv($seconds, 60);
        $s       = $seconds % 60;

        return sprintf('%02d:%02d', $m, $s);
    }

    /*
    ====================================
    BUSES SPEEDS
    ====================================
    */

    public function getBusesSpeeds(array $busIds): array
    {
        return BusTracking::whereIn('bus_id', $busIds)
            ->selectRaw('bus_id, AVG(speed) as speed')
            ->groupBy('bus_id')
            ->pluck('speed', 'bus_id')
            ->map(function ($s) {
                if ($s === null) return 30;
                return max(10, min(60, (float) $s));
            })
            ->toArray();
    }


      /*
    ====================================
    CLOSEST STATION BY DIRECTION
    ====================================
    */

    public function findClosestStationByDirection(int $busIndex, $stationsCache, string $direction)
    {
        $closest = null;
        $minDiff = PHP_INT_MAX;

        foreach ($stationsCache as $station) {

            $stIndex = $station->polyline_index ?? 0;

            if ($direction === 'ذهاب' && $stIndex >= $busIndex) {
                $diff = $stIndex - $busIndex;
                if ($diff < $minDiff) {
                    $minDiff = $diff;
                    $closest = $station;
                }
            }

            if ($direction === 'إياب' && $stIndex <= $busIndex) {
                $diff = $busIndex - $stIndex;
                if ($diff < $minDiff) {
                    $minDiff = $diff;
                    $closest = $station;
                }
            }
        }

        return $closest;
    }



     /*
    ====================================
    AVG SEGMENT TIME (FROM–TO STATIONS)
    ====================================
    */

    public function getAvgSegmentTime($routeId, $direction, $fromStationId, $toStationId)
    {
        $key = "avg_time:{$routeId}:{$direction}:{$fromStationId}:{$toStationId}";

        if (isset($this->segmentTimeCache[$key])) {
            return $this->segmentTimeCache[$key];
        }

        $cached = Redis::get($key);
        if ($cached !== null) {
            $value = (float) $cached;
            $this->segmentTimeCache[$key] = $value;
            return $value;
        }

        $value = BusStationLog::from('bus_station_logs as a')
            ->join('bus_station_logs as b', function ($join) {
                $join->on('a.trip_id', '=', 'b.trip_id')
                     ->whereColumn('b.station_order', '>', 'a.station_order');
            })
            ->where('a.route_id', $routeId)
            ->where('a.direction', $direction)
            ->where('a.station_id', $fromStationId)
            ->where('b.station_id', $toStationId)
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, a.arrival_time, b.arrival_time)) as avg_seconds')
            ->value('avg_seconds') ?? 0;

        Redis::setex($key, 3600, (string) $value);
        $this->segmentTimeCache[$key] = $value;

        return $value;
    }



       /*
    ====================================
    PRELOAD AVG SEGMENT TIMES FOR ROUTE
    ====================================
    */

    public function preloadAvgSegmentTimesForRoute($routeId, $direction, array $stationIds)
    {
        $cacheKey = "preload:{$routeId}:{$direction}";

        $cached = Redis::get($cacheKey);
        if ($cached !== null) {
            return json_decode($cached, true);
        }

        $avgTimes = [];
        for ($i = 0; $i < count($stationIds) - 1; $i++) {
            $fromId = $stationIds[$i];
            $toId   = $stationIds[$i + 1];
            $key    = "{$fromId}_{$toId}";
            $avgTimes[$key] = $this->getAvgSegmentTime($routeId, $direction, $fromId, $toId);
        }

        Redis::setex($cacheKey, 3600, json_encode($avgTimes));
        return $avgTimes;
    }

    /*
    ====================================
    ESTIMATE ETA BUS → STATION (DISTANCE / SPEED)
    ====================================
    */

    public function estimateEtaToStation(array $busPos, array $stationPos, float $speedKmh): float
    {
        $distance = $this->haversine($busPos, $stationPos);

        $speedKmh = $speedKmh ?: 30;
        $speedKmh = max(10, min(60, $speedKmh));
        $speedMs  = $speedKmh * 1000 / 3600;

        return $speedMs > 0 ? $distance / $speedMs : 0;
    }

    /*
    ====================================
    ETA FROM SOURCE TO DESTINATION USING TRIPS
    ====================================
    */

    public function etafromSourceToDestinationFromTrips(
        $trips,
        $givenTime,
        $fromStationId,
        $toStationId,
        $routeId,
        $direction
    ): float {

        if ($trips->isEmpty()) return 0;

        $secGiven = Carbon::parse($givenTime)->secondsSinceMidnight();

        $trips = $trips->sortBy('startTime')->values();

        $BUFFER               = 300;
        $CLOSE_THRESHOLD      = 900;
        $AFTER_LAST_THRESHOLD = 3600;

        $selectedTrip   = null;
        $selectedAvgEta = null;

        $firstTrip    = $trips->first();
        $lastTrip     = $trips->last();
        $secFirstTrip = Carbon::parse($firstTrip->startTime)->secondsSinceMidnight();
        $secLastTrip  = Carbon::parse($lastTrip->startTime)->secondsSinceMidnight();

        if ($secGiven < $secFirstTrip) {
            $selectedTrip = $firstTrip;

        } elseif ($secGiven > $secLastTrip) {

            $diffFromLast = abs($secGiven - $secLastTrip);

            if ($diffFromLast <= $AFTER_LAST_THRESHOLD) {
                $selectedTrip = $lastTrip;
            } else {
                $lastTrips = $trips->take(-3);
                $durations = [];

                foreach ($lastTrips as $trip) {
                    $fromLog = BusStationLog::where('trip_id', $trip->id)
                        ->where('direction', $direction)
                        ->where('station_id', $fromStationId)
                        ->first();

                    $toLog = BusStationLog::where('trip_id', $trip->id)
                        ->where('direction', $direction)
                        ->where('station_id', $toStationId)
                        ->first();

                    if ($fromLog && $toLog) {
                        $durations[] = strtotime($toLog->arrival_time) - strtotime($fromLog->arrival_time);
                    }
                }

                return count($durations) ? array_sum($durations) / count($durations) : 0;
            }

        } else {

            $tripTimes = $trips->pluck('startTime');
            $count     = $tripTimes->count();

            for ($i = 0; $i < $count - 1; $i++) {

                $secT1 = Carbon::parse($tripTimes[$i])->secondsSinceMidnight();
                $secT2 = Carbon::parse($tripTimes[$i + 1])->secondsSinceMidnight();

                if ($secGiven < $secT1 || $secGiven > $secT2) continue;

                $diffT1 = abs($secGiven - $secT1);
                $diffT2 = abs($secGiven - $secT2);

                if ($diffT1 < $CLOSE_THRESHOLD) {
                    $selectedTrip = $trips[$i];

                } elseif ($diffT2 < $CLOSE_THRESHOLD) {
                    $selectedTrip = $trips[$i + 1];

                } else {
                    $mid       = ($secT1 + $secT2) / 2;
                    $diffToMid = abs($secGiven - $mid);

                    if ($diffToMid < $BUFFER) {

                        $durations = [];

                        foreach ([$trips[$i], $trips[$i + 1]] as $trip) {
                            $fromLog = BusStationLog::where('trip_id', $trip->id)
                                ->where('direction', $direction)
                                ->where('station_id', $fromStationId)
                                ->first();

                            $toLog = BusStationLog::where('trip_id', $trip->id)
                                ->where('direction', $direction)
                                ->where('station_id', $toStationId)
                                ->first();

                            if ($fromLog && $toLog) {
                                $durations[] = strtotime($toLog->arrival_time) - strtotime($fromLog->arrival_time);
                            }
                        }

                        $selectedAvgEta = count($durations)
                            ? array_sum($durations) / count($durations)
                            : 0;

                    } elseif ($secGiven < $mid) {
                        $selectedTrip = $trips[$i];
                    } else {
                        $selectedTrip = $trips[$i + 1];
                    }
                }

                break;
            }
        }

        if ($selectedAvgEta !== null) {
            return max(0, $selectedAvgEta);
        }

        if (!$selectedTrip) return 0;

        $fromLog = BusStationLog::where('trip_id', $selectedTrip->id)
            ->where('direction', $direction)
            ->where('station_id', $fromStationId)
            ->first();

        $toLog = BusStationLog::where('trip_id', $selectedTrip->id)
            ->where('direction', $direction)
            ->where('station_id', $toStationId)
            ->first();

        if (!$fromLog || !$toLog) return 0;

        $eta = abs(
            Carbon::parse($toLog->arrival_time)->secondsSinceMidnight() -
            Carbon::parse($fromLog->arrival_time)->secondsSinceMidnight()
        );

        return max(0, $eta);
    }

    /*
    ====================================
    CALCULATE FULL ETA:
    BUS → NEAREST STATION + NEAREST → DESTINATION
    ====================================
    */

    public function calculateEtaBusToDestinationFull(
        float $busLat,
        float $busLon,
        int $routeId,
        string $direction,
        int $destinationStationId,
        $stationsCache,
        array $polyline,
        array $avgTimes
    ): int {
        // 1) موقع الباص على الـ polyline
        $busIndex = $this->findClosestPointIndex($polyline, [
            'lat' => $busLat,
            'lon' => $busLon,
        ]);

        // 2) أقرب محطة حسب الاتجاه
        $closestStation = $this->findClosestStationByDirection(
            $busIndex,
            $stationsCache,
            $direction
        );

        if (!$closestStation) {
            return 0;
        }

        // 3) ETA من موقع الباص لأقرب محطة (مسافة / سرعة)
        $busPos = ['lat' => $busLat, 'lon' => $busLon];
        $stationPos = ['lat' => $closestStation->Latitude, 'lon' => $closestStation->Longitude];

        // ممكن تعدلي السرعة حسب بياناتك أو من BusTracking
        $defaultSpeedKmh = 30;
        $etaBusToNearest = $this->estimateEtaToStation($busPos, $stationPos, $defaultSpeedKmh);

        // 4) ETA من أقرب محطة إلى آخر محطة في المسار بنفس الاتجاه
        $trips = BusStationLog::where('route_id', $routeId)
            ->where('direction', $direction)
            ->selectRaw('trip_id as id, MIN(arrival_time) as startTime')
            ->groupBy('trip_id')
            ->get();

        $givenTime = Carbon::now()->toTimeString();

        $etaNearestToDestination = $this->etafromSourceToDestinationFromTrips(
            $trips,
            $givenTime,
            $closestStation->id,
            $destinationStationId,
            $routeId,
            $direction
        );

        // 5) المجموع الكلي
        $totalEta = (int) round($etaBusToNearest + $etaNearestToDestination);

        return max(0, $totalEta);
    }



   
    public function generateBusesOnFullPolyline(
        array $polyline,
        $buses,
        array $speeds = []
    ): array {
    
        $busCount = $buses->count();
    
        if ($busCount == 0 || count($polyline) < 2) {
            return [];
        }
    
        $totalDistance = 0;
        $distances = [0];
    
        for ($i = 0; $i < count($polyline) - 1; $i++) {
    
            $segmentDistance = $this->haversine(
                $polyline[$i],
                $polyline[$i + 1]
            );
    
            $totalDistance += $segmentDistance;
    
            $distances[] = $totalDistance;
        }
    
        
    
        $usedDistances = [];
        $results = [] ;
    
        foreach ($buses as $index => $bus) {
    
            do{
            $targetDistance = mt_rand(0,(int)$totalDistance);
            $tooClose = false ;
            foreach($usedDistances as $used)
            {
                if(abs($used -$targetDistance) < 300)
                {
    
                    $tooClose = true ;
                    break ;
                }
            }
        }while($tooClose) ;
    
        $usedDistances[] = $targetDistance  ;
    
            for ($i = 0; $i < count($distances) - 1; $i++) {
    
                if (
                    $targetDistance >= $distances[$i]
                    &&
                    $targetDistance <= $distances[$i + 1]
                ) {
    
                    $segmentLength =
                        $distances[$i + 1] - $distances[$i];
    
                    $ratio =
                        $segmentLength > 0
                        ? ($targetDistance - $distances[$i]) / $segmentLength
                        : 0;
    
                    $lat =
                        $polyline[$i]['lat']
                        +
                        (($polyline[$i + 1]['lat'] - $polyline[$i]['lat']) * $ratio);
    
                    $lon =
                        $polyline[$i]['lon']
                        +
                        (($polyline[$i + 1]['lon'] - $polyline[$i]['lon']) * $ratio);
    
                    $results[] = [
                        'lat' => $lat,
                        'lon' => $lon,
                        'segment_index' => $i,
                        'progress' => $ratio,
                        'speed_kmh' => round($speeds[$bus->id] ?? 30),
                    ];
    
                    break;
                }
            }
        }
    
        return $results;
    }
    
    



   

    public function haversine($p1, $p2)
    {
        $R    = 6371000;
        $dLat = deg2rad($p2['lat'] - $p1['lat']);
        $dLon = deg2rad($p2['lon'] - $p1['lon']);

        $a = sin($dLat / 2) ** 2 +
            cos(deg2rad($p1['lat'])) *
            cos(deg2rad($p2['lat'])) *
            sin($dLon / 2) ** 2;

        return 2 * $R * atan2(sqrt($a), sqrt(1 - $a));
    }


 

}