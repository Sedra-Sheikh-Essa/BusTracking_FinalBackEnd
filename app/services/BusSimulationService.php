<?php

namespace App\Services;

use App\Models\BusTracking;
use App\Models\BusStationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Redis;

class BusSimulationService
{
    protected array $kmlCache = [];
    protected array $segmentTimeCache = [];

    /*
    ====================================
    KML FILE MAP
    ====================================
    */

    public function getKmlFile(int $routeId, string $direction): string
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
                'forward'  => 'تطبيق مدينة ذهاب.kml',
                'backward' => 'تطبيق مدينة إياب.kml',
            ],
            2 => [
                'forward'  => 'تطبيق مباشر ذهاب.kml',
                'backward' => 'تطبييق مباشر إياب.kml',
            ],
            3 => [
                'forward'  => 'تطبيق ادخار ذهاب.kml',
                'backward' => 'تطبيق ادخار اياب.kml',
            ],
        ];

        return $files[$routeId][$direction] ?? $files[1]['forward'];
    }

    /*
    ====================================
    PARSE KML
    ====================================
    */

    public function getPolylineFromKmlFile(string $file): array
    {
        if (isset($this->kmlCache[$file])) {
            return $this->kmlCache[$file];
        }

        $path = storage_path("app/imports/{$file}");

        if (!file_exists($path)) {
            throw new \Exception("KML file not found: " . $path);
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

        $this->kmlCache[$file] = $allPoints;
        return $allPoints;
    }

    /*
    ====================================
    HAVERSINE
    ====================================
    */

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

    /*
    ====================================
    FIND CLOSEST POINT INDEX (مع دعم تحديد نطاق البحث)
    ====================================
    */

    public function findClosestPointIndex(array $polyline, array $target, ?int $prevIndex = null, int $maxJump = 50): int
    {
        $minDist   = PHP_FLOAT_MAX;
        $bestIndex = 0;

        foreach ($polyline as $i => $point) {
            if ($prevIndex !== null && abs($i - $prevIndex) > $maxJump) {
                continue;
            }
            $dist = $this->haversine($target, $point);
            if ($dist < $minDist) {
                $minDist   = $dist;
                $bestIndex = $i;
            }
        }

        if ($prevIndex !== null && $bestIndex == 0 && $minDist > 50) {
            $minDist   = PHP_FLOAT_MAX;
            $bestIndex = 0;
            foreach ($polyline as $i => $point) {
                $dist = $this->haversine($target, $point);
                if ($dist < $minDist) {
                    $minDist   = $dist;
                    $bestIndex = $i;
                }
            }
        }

        return $bestIndex;
    }

    /*
    ====================================
    GET BUSES SPEEDS
    ====================================
    */

    public function getBusesSpeeds(array $busIds): array
    {
        return BusTracking::whereIn('bus_id', $busIds)
            ->selectRaw('bus_id, AVG(speed) as speed')
            ->groupBy('bus_id')
            ->pluck('speed', 'bus_id')
            ->map(fn($s) => $s ? $s : null)
            ->toArray();
    }

    /*
    ====================================
    GENERATE BUSES ON POLYLINE BEFORE FROM
    ====================================
    */

    public function generateBusesOnPolylineBeforeFrom(
        array $polyline,
        $buses,
        array $speeds = []
    ): array {
        $busCount = $buses->count();

        if (count($polyline) < 2) {
            return [];
        }

        $results       = [];
        $totalDistance = 0;
        $distances     = [0];

        for ($i = 0; $i < count($polyline) - 1; $i++) {
            $d             = $this->haversine($polyline[$i], $polyline[$i + 1]);
            $totalDistance += $d;
            $distances[]   = $totalDistance;
        }

        if ($totalDistance == 0) {
            return [];
        }

        $spacing = max(30, $totalDistance / ($busCount + 1));

        foreach ($buses as $b => $bus) {
            $targetDistance = $totalDistance - (($b + 1) * $spacing);

            for ($i = 0; $i < count($distances) - 1; $i++) {
                if ($distances[$i] <= $targetDistance && $targetDistance <= $distances[$i + 1]) {
                    $segmentLength = $distances[$i + 1] - $distances[$i];
                    $ratio         = $segmentLength > 0
                        ? ($targetDistance - $distances[$i]) / $segmentLength
                        : 0;

                    $lat = $polyline[$i]['lat'] + $ratio * ($polyline[$i + 1]['lat'] - $polyline[$i]['lat']);
                    $lon = $polyline[$i]['lon'] + $ratio * ($polyline[$i + 1]['lon'] - $polyline[$i]['lon']);

                    $speedKmh = $speeds[$bus->id] ?? 10;
                    $results[] = [
                        'lat'           => $lat,
                        'lon'           => $lon,
                        'segment_index' => $i,
                        'progress'      => $ratio,
                        'speed_kmh'     => round($speedKmh),
                        'speed_mps'     => $speedKmh * 1000 / 3600,
                    ];
                    break;
                }
            }
        }

        return $results;
    }

    /*
    ====================================
    CALCULATE REMAINING DISTANCE
    ====================================
    */

    public function calculateRemainingDistance(array $polyline, int $startIndex, int $endIndex): float
    {
        if ($startIndex >= $endIndex) return 0;

        $distance = 0;

        for ($i = $startIndex; $i < $endIndex; $i++) {
            if (!isset($polyline[$i + 1])) break;
            $distance += $this->haversine($polyline[$i], $polyline[$i + 1]);
        }

        return $distance;
    }

    /*
    ====================================
    MOVE ALONG POLYLINE (MODIFIED - مع تحسين لمنع القفزات)
    ====================================
    */

    public function moveAlongPolyline(
        array $polyline,
        int   $segmentIndex,
        float $progress,
        float $distanceMeters
    ): array {
        $totalPoints = count($polyline);

        if ($totalPoints < 2 || $distanceMeters <= 0) {
            $safeIndex = max(0, min($segmentIndex, $totalPoints - 1));
            return [
                'lat'           => $polyline[$safeIndex]['lat'] ?? 0.0,
                'lon'           => $polyline[$safeIndex]['lon'] ?? 0.0,
                'segment_index' => $safeIndex,
                'progress'      => $progress,
            ];
        }

        $segmentIndex = max(0, min($segmentIndex, $totalPoints - 2));
        $progress     = max(0.0, min(1.0, $progress));
        $remaining    = $distanceMeters;
        $maxStep      = 30;

        $lat = $polyline[$segmentIndex]['lat'];
        $lon = $polyline[$segmentIndex]['lon'];

        while ($segmentIndex < $totalPoints - 1 && $remaining > 0) {
            $p1            = $polyline[$segmentIndex];
            $p2            = $polyline[$segmentIndex + 1];
            $segmentLength = $this->haversine($p1, $p2);

            if ($segmentLength < 0.001) {
                $segmentIndex++;
                $progress = 0.0;
                continue;
            }

            $remainingInSegment = $segmentLength * (1.0 - $progress);
            $step = min($remaining, $maxStep, $remainingInSegment);

            if ($step <= 0) {
                $segmentIndex++;
                $progress = 0.0;
                continue;
            }

            $newProgress = $progress + ($step / $segmentLength);
            $newProgress = min(1.0, max(0.0, $newProgress));

            $lat = $p1['lat'] + $newProgress * ($p2['lat'] - $p1['lat']);
            $lon = $p1['lon'] + $newProgress * ($p2['lon'] - $p1['lon']);

            $remaining -= $step;
            $progress = $newProgress;

            if ($progress >= 1.0 && $segmentIndex < $totalPoints - 1) {
                $segmentIndex++;
                $progress = 0.0;
            }
        }

        if ($segmentIndex >= $totalPoints - 1) {
            $last = $polyline[$totalPoints - 1];
            return [
                'lat'           => $last['lat'],
                'lon'           => $last['lon'],
                'segment_index' => $totalPoints - 1,
                'progress'      => 1.0,
            ];
        }

        return [
            'lat'           => $lat,
            'lon'           => $lon,
            'segment_index' => $segmentIndex,
            'progress'      => $progress,
        ];
    }

    /*
    ====================================
    GET NEXT STATION
    ====================================
    */

    public function getNextStation($stations, $busIndex)
    {
        if (!$stations || count($stations) == 0) {
            return null;
        }

        foreach ($stations as $station) {
            if (!isset($station->polyline_index)) {
                continue;
            }
            if ($station->polyline_index >= $busIndex) {
                return $station;
            }
        }

        return $stations->last();
    }

    /*
    ====================================
    GET PREVIOUS STATION
    ====================================
    */

    public function getPreviousStation($stationsCache, $busIndex)
    {
        if (!$stationsCache || count($stationsCache) == 0) {
            return null;
        }

        $prev = null;
        foreach ($stationsCache as $station) {
            if (!isset($station->polyline_index)) {
                continue;
            }
            if ($station->polyline_index < $busIndex) {
                $prev = $station;
            } else {
                break;
            }
        }
        return $prev;
    }

    /*
    ====================================
    GET AVERAGE SEGMENT TIME (with Redis)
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

        Redis::setex($key, 3600, (string)$value);
        $this->segmentTimeCache[$key] = $value;

        return $value;
    }

    /*
    ====================================
    PRELOAD ALL AVG SEGMENT TIMES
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
            $toId = $stationIds[$i + 1];
            $key = "{$fromId}_{$toId}";
            $avgTimes[$key] = $this->getAvgSegmentTime($routeId, $direction, $fromId, $toId);
        }

        Redis::setex($cacheKey, 3600, json_encode($avgTimes));
        return $avgTimes;
    }

    /*
    ====================================
    CALCULATE ETA BUS TO SOURCE (HISTORICAL) - معدلة لقبول busIndex
    ====================================
    */

    public function calculateEtaBusToSourceHistorical(
        $busLat, $busLon,
        $routeId, $direction,
        $sourceStationId,
        $stationsCache,
        $polyline,
        array $avgTimes,
        ?int $busIndex = null
    ): float {
        if ($busIndex === null) {
            $busIndex = $this->findClosestPointIndex($polyline, ['lat' => $busLat, 'lon' => $busLon]);
        }
        $nextStation = $this->getNextStation($stationsCache, $busIndex);
        if (!$nextStation) return 0;

        $prevStation = $this->getPreviousStation($stationsCache, $busIndex);
        $partialTime = 0;

        if ($prevStation) {
            $segmentTotalDistance = $this->haversine(
                ['lat' => $prevStation->Latitude, 'lon' => $prevStation->Longitude],
                ['lat' => $nextStation->Latitude, 'lon' => $nextStation->Longitude]
            );
            $segmentKey = "{$prevStation->id}_{$nextStation->id}";
            $segmentAvgTime = $avgTimes[$segmentKey] ?? 0;
            $remainingDistance = $this->haversine(
                ['lat' => $busLat, 'lon' => $busLon],
                ['lat' => $nextStation->Latitude, 'lon' => $nextStation->Longitude]
            );
            $ratio = $segmentTotalDistance > 0 ? $remainingDistance / $segmentTotalDistance : 0;
            $partialTime = $ratio * $segmentAvgTime;
        } else {
            $remainingDistance = $this->haversine(
                ['lat' => $busLat, 'lon' => $busLon],
                ['lat' => $nextStation->Latitude, 'lon' => $nextStation->Longitude]
            );
            $defaultSpeed = 10;
            $speedMs = ($defaultSpeed * 1000) / 3600;
            $partialTime = $speedMs > 0 ? $remainingDistance / $speedMs : 0;
        }

        $timeNextToSource = 0;
        $currentId = $nextStation->id;
        $found = false;
        foreach ($stationsCache as $station) {
            if ($found) {
                $segmentKey = "{$currentId}_{$station->id}";
                $timeNextToSource += $avgTimes[$segmentKey] ?? 0;
                $currentId = $station->id;
                if ($station->id == $sourceStationId) break;
            }
            if ($station->id == $currentId) $found = true;
        }

        return $partialTime + $timeNextToSource;
    }

    /*
    ====================================
    ESTIMATE ETA TO STATION
    ====================================
    */

    public function estimateEtaToStation($busPos, $stationPos, $speedKmh)
    {
        $distance = $this->haversine($busPos, $stationPos);

        $speedKmh = $speedKmh ?: 30;
        $speedKmh = max(10, min(60, $speedKmh));
        $speedMs  = $speedKmh * 1000 / 3600;

        return $speedMs > 0 ? $distance / $speedMs : 0;
    }

    /*
    ====================================
    GET SELECTED TRIP
    ====================================
    */

    public function getSelectedTrip($trips, $givenTime)
    {
        if ($trips->isEmpty()) {
            return null;
        }

        $secGiven = Carbon::parse($givenTime)->secondsSinceMidnight();
        $trips = $trips->sortBy('startTime')->values();

        $BUFFER               = 300;
        $CLOSE_THRESHOLD      = 900;
        $AFTER_LAST_THRESHOLD = 3600;

        $selectedTrip = null;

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
                return [
                    'type' => 'after_last',
                    'trips' => collect($trips->take(-3))
                ];
            }
        } else {
            $tripTimes = $trips->pluck('startTime');
            $count = $tripTimes->count();

            for ($i = 0; $i < $count - 1; $i++) {
                $secT1 = Carbon::parse($tripTimes[$i])->secondsSinceMidnight();
                $secT2 = Carbon::parse($tripTimes[$i + 1])->secondsSinceMidnight();

                if ($secGiven < $secT1 || $secGiven > $secT2) {
                    continue;
                }

                $diffT1 = abs($secGiven - $secT1);
                $diffT2 = abs($secGiven - $secT2);

                if ($diffT1 < $CLOSE_THRESHOLD) {
                    $selectedTrip = $trips[$i];
                } elseif ($diffT2 < $CLOSE_THRESHOLD) {
                    $selectedTrip = $trips[$i + 1];
                } else {
                    $mid = ($secT1 + $secT2) / 2;
                    $diffToMid = abs($secGiven - $mid);

                    if ($diffToMid < $BUFFER) {
                        return [
                            'type' => 'between',
                            'trips' => collect([
                                $trips[$i],
                                $trips[$i + 1]
                            ])
                        ];
                    } elseif ($secGiven < $mid) {
                        $selectedTrip = $trips[$i];
                    } else {
                        $selectedTrip = $trips[$i + 1];
                    }
                }
                break;
            }
        }

        return $selectedTrip;
    }

    /*
    ====================================
    CONVERT STOP DURATION (تم تعديلها إلى public)
    ====================================
    */

    public function convertStopDurationToSeconds($duration): int
    {
        if (is_numeric($duration)) {
            return (int) $duration;
        }

        if (is_string($duration)) {
            if (preg_match('/(\d{2}):(\d{2}):(\d{2})$/', $duration, $matches)) {
                return (int) $matches[1] * 3600 + (int) $matches[2] * 60 + (int) $matches[3];
            }
            if (preg_match('/\d{4}-\d{2}-\d{2} (\d{2}):(\d{2}):(\d{2})$/', $duration, $matches)) {
                return (int) $matches[1] * 3600 + (int) $matches[2] * 60 + (int) $matches[3];
            }
            if (preg_match('/(\d+)$/', $duration, $matches)) {
                return (int) $matches[0];
            }
        }
        return 0;
    }

    /*
    ====================================
    GET STATIONS STOP DURATIONS
    ====================================
    */

    public function getStationsStopDurations(
        $trips,
        $givenTime,
        $routeId,
        $direction
    ) {
        $selectedTrip = $this->getSelectedTrip($trips, $givenTime);

        if (!$selectedTrip) {
            return [];
        }

        if (!is_array($selectedTrip)) {
            return BusStationLog::where('trip_id', $selectedTrip->id)
                ->where('route_id', $routeId)
                ->where('direction', $direction)
                ->orderBy('station_order')
                ->get()
                ->mapWithKeys(function ($row) {
                    return [
                        $row->station_id => [
                            'station_order' => $row->station_order,
                            'stop_duration' => $this->convertStopDurationToSeconds($row->stop_duration)
                        ]
                    ];
                })
                ->toArray();
        }

        $stations = [];

        foreach ($selectedTrip['trips'] as $trip) {
            $logs = BusStationLog::where('trip_id', $trip->id)
                ->where('route_id', $routeId)
                ->where('direction', $direction)
                ->orderBy('station_order')
                ->get();

            foreach ($logs as $log) {
                if (!isset($stations[$log->station_id])) {
                    $stations[$log->station_id] = [
                        'station_order' => $log->station_order,
                        'values' => []
                    ];
                }

                $stations[$log->station_id]['values'][] = $this->convertStopDurationToSeconds($log->stop_duration);
            }
        }

        foreach ($stations as $stationId => $data) {
            $stations[$stationId] = [
                'station_order' => $data['station_order'],
                'stop_duration' => count($data['values'])
                    ? array_sum($data['values']) / count($data['values'])
                    : 0
            ];
        }

        return $stations;
    }

    /*
    ====================================
    ETA FROM SOURCE TO DESTINATION FROM TRIPS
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
        $cacheKey = "eta_trip:{$routeId}:{$direction}:{$fromStationId}:{$toStationId}:{$givenTime}";
        $cached = Redis::get($cacheKey);
        if ($cached !== null) {
            return (float) $cached;
        }

        if ($trips->isEmpty()) return 0;

        $selectedTrip = $this->getSelectedTrip($trips, $givenTime);

        if (!$selectedTrip) {
            return 0;
        }
        if (is_array($selectedTrip)) {
            $durations = [];

            foreach ($selectedTrip['trips'] as $trip) {
                $fromLog = BusStationLog::where('trip_id', $trip->id)
                    ->where('direction', $direction)
                    ->where('station_id', $fromStationId)
                    ->first();

                $toLog = BusStationLog::where('trip_id', $trip->id)
                    ->where('direction', $direction)
                    ->where('station_id', $toStationId)
                    ->first();

                if ($fromLog && $toLog) {
                    $durations[] =
                        strtotime($toLog->arrival_time)
                        - strtotime($fromLog->arrival_time);
                }
            }

            $result = count($durations)
                ? array_sum($durations) / count($durations)
                : 0;

            Redis::setex($cacheKey, 60, (string)$result);

            return $result;
        }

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

        $result = max(0, $eta);
        Redis::setex($cacheKey, 60, (string)$result);
        return $result;
    }

    /*
    ====================================
    CALCULATE REMAINING DISTANCE WITH PROGRESS
    ====================================
    */

public function calculateRemainingDistanceWithProgress(
    array $polyline,
    int $startSegment,
    float $progress,
    int $targetIndex
): float {

    if ($startSegment > $targetIndex) {
        return 0;
    }

    if ($startSegment == $targetIndex) {

        if (!isset($polyline[$targetIndex + 1])) {
            return 0;
        }

        $segmentLength = $this->haversine(
            $polyline[$targetIndex],
            $polyline[$targetIndex + 1]
        );

        return $segmentLength * (1 - $progress);
    }

    $distance = 0;

    $segmentLength = $this->haversine(
        $polyline[$startSegment],
        $polyline[$startSegment + 1]
    );

    $distance += $segmentLength * (1 - $progress);

    for ($i = $startSegment + 1; $i < $targetIndex; $i++) {

        if (!isset($polyline[$i + 1])) {
            break;
        }

        $distance += $this->haversine(
            $polyline[$i],
            $polyline[$i + 1]
        );
    }

    return $distance;
}

    /*
    ====================================
    FORMAT DURATION TO MIN:SEC
    ====================================
    */

    public function formatDurationToMinSec($seconds): string
    {
        $minutes          = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d', $minutes, $remainingSeconds);
    }

    /*
    ====================================
    MOVE ALONG POLYLINE BACKWARD
    ====================================
    */

    public function moveAlongPolylineBackward($polyline, $startSegment, $startProgress, $distanceMeters)
    {
        $remainingDistance = $distanceMeters;
        $currentSegment = $startSegment;
        $currentProgress = $startProgress;

        for ($i = $currentSegment; $i >= 1 && $remainingDistance > 0; $i--) {
            $p1 = $polyline[$i];
            $p2 = $polyline[$i - 1];

            $segmentLength = $this->haversine(
                ['lat' => $p1['lat'], 'lon' => $p1['lon']],
                ['lat' => $p2['lat'], 'lon' => $p2['lon']]
            );

            $distanceToTravel = $segmentLength * $currentProgress;

            if ($distanceToTravel >= $remainingDistance) {
                $fraction = $remainingDistance / $segmentLength;
                $lat = $p1['lat'] + ($p2['lat'] - $p1['lat']) * $fraction;
                $lon = $p1['lon'] + ($p2['lon'] - $p1['lon']) * $fraction;
                return [
                    'lat' => $lat,
                    'lon' => $lon,
                    'segment_index' => $i,
                    'progress' => max(0, $currentProgress - $fraction)
                ];
            }

            $remainingDistance -= $distanceToTravel;
            $currentSegment = $i - 1;
            $currentProgress = 1.0;
        }

        return [
            'lat' => $polyline[0]['lat'],
            'lon' => $polyline[0]['lon'],
            'segment_index' => 0,
            'progress' => 0
        ];
    }

    /*
    ====================================
    GET POINT AT DISTANCE (Helper) - تم تعديلها لإضافة startIndex
    ====================================
    */

    public function getPointAtDistance(array $polyline, float $distance, int $startIndex = 0): array
    {
        $cumDist = 0;

        for ($i = $startIndex; $i < count($polyline) - 1; $i++) {
            $segDist = $this->haversine($polyline[$i], $polyline[$i + 1]);
            if ($cumDist + $segDist >= $distance) {
                $remaining = $distance - $cumDist;
                $ratio = $segDist > 0 ? $remaining / $segDist : 0;
                return [
                    'lat'           => $polyline[$i]['lat'] + $ratio * ($polyline[$i + 1]['lat'] - $polyline[$i]['lat']),
                    'lon'           => $polyline[$i]['lon'] + $ratio * ($polyline[$i + 1]['lon'] - $polyline[$i]['lon']),
                    'segment_index' => $i,
                    'progress'      => $ratio,
                ];
            }
            $cumDist += $segDist;
        }

        $last = $polyline[count($polyline) - 1];
        return [
            'lat'           => $last['lat'],
            'lon'           => $last['lon'],
            'segment_index' => count($polyline) - 1,
            'progress'      => 1.0,
        ];
    }

    /*
    ====================================
    GENERATE BUSES BEFORE STATION
    ====================================
    */

    public function generateBusesBeforeStation(array $polyline, int $fromIndex, $buses, array $speeds = []): array
    {
        $busCount = $buses->count();
        if ($busCount == 0 || $fromIndex <= 0 || count($polyline) < 2) {
            return [];
        }

        $totalDist = 0;
        for ($i = 0; $i < $fromIndex; $i++) {
            $totalDist += $this->haversine($polyline[$i], $polyline[$i + 1]);
        }

        if ($totalDist <= 0) {
            return [];
        }

        $spacing = $totalDist / ($busCount + 1);
        $results = [];

        foreach ($buses as $idx => $bus) {
            $targetDist = $spacing * ($idx + 1);
            if ($targetDist > $totalDist) {
                $targetDist = $totalDist;
            }

            $pos = $this->getPointAtDistance($polyline, $targetDist);

            $speedKmh = $speeds[$bus->id] ?? 10;

            $results[] = [
                'lat'           => $pos['lat'],
                'lon'           => $pos['lon'],
                'segment_index' => $pos['segment_index'],
                'progress'      => $pos['progress'],
                'speed_kmh'     => round($speedKmh),
                'speed_mps'     => $speedKmh * 1000 / 3600,
            ];
        }

        return $results;
    }

    /*
    ====================================
    CALCULATE STOP TIME BETWEEN POSITIONS
    ====================================
    */

    public function calculateStopTimeBetweenPositions(
        $stationsCache,
        array $stopScheduleFull,
        int $busSegmentIndex,
        float $busProgress,
        int $targetIndex
    ): float {
        $nextStationOrder = null;
        foreach ($stationsCache as $st) {
            if ($st->polyline_index >= $busSegmentIndex) {
                if ($st->polyline_index == $busSegmentIndex && $busProgress > 0) {
                    continue;
                }
                $nextStationOrder = $st->station_order;
                break;
            }
        }
        if ($nextStationOrder === null) {
            $nextStationOrder = $stationsCache->last()->station_order;
        }

        $targetOrder = null;
        foreach ($stationsCache as $st) {
            if ($st->polyline_index == $targetIndex) {
                $targetOrder = $st->station_order;
                break;
            }
        }
        if ($targetOrder === null) {
            $targetOrder = $stationsCache->last()->station_order;
        }

        $totalStopTime = 0;
        $startOrder = $nextStationOrder;
        $endOrder = $targetOrder;

        if ($startOrder >= $endOrder) {
            return 0;
        }

        foreach ($stopScheduleFull as $stationId => $data) {
            $station = $stationsCache->firstWhere('id', $stationId);
            if (!$station) continue;
            $order = $station->station_order;
            if ($order > $startOrder && $order < $endOrder) {
                $totalStopTime += (float) ($data['stop_duration'] ?? 0);
            }
        }

        return $totalStopTime;
    }

    /*
    ====================================
    VALIDATE DESTINATION AFTER SOURCE
    ====================================
    */

    public function validateDestinationAfterSource($fromIndex, $destinationIndex): bool
    {
        return $destinationIndex > $fromIndex;
    }

    // ==============================================================
    // دوال مساعدة جديدة لدعم التوقف
    // ==============================================================

    public function getCurrentStationOrder($stationsCache, int $segmentIndex, float $progress): ?int
    {
        $order = null;
        foreach ($stationsCache as $station) {
            if ($station->polyline_index < $segmentIndex ||
                ($station->polyline_index == $segmentIndex && $progress >= 0.5)) {
                $order = $station->station_order;
            } else {
                break;
            }
        }
        return $order ?? ($stationsCache->first()->station_order ?? null);
    }

    public function sumStopDurations($stationsCache, int $fromOrder, int $toOrder): float
    {
        $total = 0;
        foreach ($stationsCache as $station) {
            if ($station->station_order >= $fromOrder && $station->station_order <= $toOrder) {
                $total += (float) ($station->stop_duration ?? 0);
            }
        }
        return $total;
    }

    public function simulateMovementWithStops(
        array $polyline,
        int $startSegment,
        float $startProgress,
        float $elapsedSec,
        $stationsCache,
        int $sourceStationId,
        int $destinationStationId,
        float $drivingSpeedToSource,
        float $drivingSpeedSourceToDest,
        float $totalStopToSource,
        float $totalStopSourceToDest
    ): array {
        return [
            'lat' => $polyline[$startSegment]['lat'] ?? 0,
            'lon' => $polyline[$startSegment]['lon'] ?? 0,
            'segment_index' => $startSegment,
            'progress' => $startProgress,
            'eta_to_source' => 0,
            'eta_source_to_dest' => 0,
        ];
    }
}