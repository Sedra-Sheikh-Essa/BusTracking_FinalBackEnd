<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bus;
use App\Models\Station;
use App\Models\BusStationLog;
use App\Models\BusTracking;
use App\Services\BusSimulationService;
use App\Models\Trip;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class BusTrackingController extends Controller
{

    public function simulateRoute(Request $request, BusSimulationService $service)
    {
        $validated = $request->validate([
            'from' => 'required|integer|exists:stations,id',
            'to'   => 'required|integer|exists:stations,id',
            'time' => 'required|date_format:H:i:s',
        ]);

        $fromStation = Station::find($request->from);
        $toStation   = Station::find($request->to);

        if (!$fromStation || !$toStation) {
            return response()->json(['error' => 'Invalid stations'], 404);
        }

        $matches = BusStationLog::from('bus_station_logs as from_log')
            ->join('bus_station_logs as to_log', function ($join) {
                $join->on('from_log.route_id',  '=', 'to_log.route_id')
                     ->on('from_log.direction', '=', 'to_log.direction')
                     ->on('from_log.trip_id',   '=', 'to_log.trip_id');
            })
            ->join('routes', 'routes.id', '=', 'from_log.route_id')
            ->where('from_log.station_id', $fromStation->id)
            ->where('to_log.station_id',   $toStation->id)
            ->whereColumn('to_log.station_order', '>', 'from_log.station_order')
            ->select(
                'from_log.route_id',
                'from_log.direction',
                'routes.RouteName as route_name'
            )
            ->groupBy('from_log.route_id', 'from_log.direction', 'routes.RouteName')
            ->get();

        if ($matches->isEmpty()) {
            return response()->json(['message' => 'الرحلة انتهت'], 404);
        }

        $grouped = [];

        foreach ($matches as $match) {

            $key = $match->route_id . '_' . $match->direction;

             $currentHour = (int) Carbon::createFromFormat('H:i:s', $request->time)->format('H');
            $routeEndHours = [ 2 => 17, //  مباشر
                               1 => 19, //  مدينة جامعية
                                3 => 21, // ادخار 
                             ];

             if ( isset($routeEndHours[$match->route_id]) && $currentHour >= $routeEndHours[$match->route_id] ) 
             { 
                $grouped[$key] = [ 'route_id' => $match->route_id, 
                                   'route_name' => $match->route_name, 
                                   'direction' => $match->direction, 
                                   'message' => 'انتهى الدوام ولا توجد رحلات متاحة على هذا المسار', 'buses' => [], 
                                ]; 
                                   continue; 
            }


            $redisKey     = "bus_sim:{$fromStation->id}:{$toStation->id}:{$match->route_id}:{$match->direction}";
            $cachedData   = null;
            $elapsedSec   = 0;

            $raw = Redis::get($redisKey);

            if ($raw) {
                $decoded = json_decode($raw, true);

                if (is_array($decoded) && !empty($decoded['buses'])) {
                    $savedTime   = $decoded['saved_time'] ?? null;
                    $requestTime = Carbon::createFromFormat('H:i:s', $request->time);

                    if ($savedTime) {
                        try {
                            $secSaved   = Carbon::createFromFormat('H:i:s', $savedTime)->secondsSinceMidnight();
                            $secCurrent = Carbon::createFromFormat('H:i:s', $request->time)->secondsSinceMidnight();
                            $elapsedSec = max(0, $secCurrent - $secSaved);
                        } catch (\Throwable $e) {
                            $elapsedSec = 0;
                        }
                    }

                    $maxEta = $decoded['max_eta_seconds'] ?? 0;
                    if ($elapsedSec > 0 && $elapsedSec < $maxEta) {
                        $cachedData = $decoded;
                    }
                }
            }

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'route_id'   => $match->route_id,
                    'route_name' => $match->route_name,
                    'direction'  => $match->direction,
                    'buses'      => [],
                ];
            }

            if (!empty($grouped[$key]['buses'])) {
                continue;
            }

            $polyline = $service->getPolylineFromKmlFile(
                $service->getKmlFile($match->route_id, $match->direction)
            );

            $fromIndex = $service->findClosestPointIndex(
                $polyline,
                ['lat' => $fromStation->Latitude, 'lon' => $fromStation->Longitude]
            );

           // 🌟 حساب الـ index للوجهة (Destination) لمنع الـ Undefined variable داخل الـ كاش
            $destinationIndex = $service->findClosestPointIndex(
                $polyline,
                ['lat' => $toStation->Latitude, 'lon' => $toStation->Longitude]
            );

            if ($fromIndex == 0) {
                $polylineBefore = array_slice($polyline, 0, 20);
            } else {
                $polylineBefore = array_slice($polyline, 0, $fromIndex);
            }

            if (empty($polylineBefore)) {
                $polylineBefore = [$polyline[$fromIndex]];
            }

            $buses = Bus::where('route_id', $match->route_id)->limit(4)->get();

            if ($buses->isEmpty()) {
                continue;
            }

            /*
            ====================================
            تجهيز البيانات التاريخية
            ====================================
            */
            $stationsCache = BusStationLog::where('route_id', $match->route_id)
                ->where('direction', $match->direction)
                ->orderBy('station_order')
                ->get()
                ->map(function ($log) {
                    $station = Station::find($log->station_id);
                    if (!$station) return null;
                    $station->station_order = $log->station_order;
                    return $station;
                })
                ->filter()
                ->values();

            foreach ($stationsCache as $st) {
                $st->polyline_index = $service->findClosestPointIndex(
                    $polyline,
                    ['lat' => $st->Latitude, 'lon' => $st->Longitude]
                );
            }

            $stationIds = $stationsCache->pluck('id')->toArray();
            $avgTimes = $service->preloadAvgSegmentTimesForRoute($match->route_id, $match->direction, $stationIds);

            /*
            ====================================
            CASE A: cached request
            ====================================
            */
            if ($cachedData) { 
                foreach ($cachedData['buses'] as $cachedBus) {
                    $busId = $cachedBus['bus_id']; 
                    
                    // استرجاع القيم الأصلية من الكاش
                    $oldEtaSourceDst = (float) $cachedBus['source_to_destination_seconds'];
                    $oldEtaToSource = (float) $cachedBus['bus_to_source_seconds'];
                    $effectiveSpeedMps = (float) ($cachedBus['effective_speed_mps'] ?? 
                                                  ($cachedBus['speed_kmh'] * 1000 / 3600));
                    
                    $oldSegment = (int) ($cachedBus['segment_index'] ?? 0);
                    $oldProgress = (float) ($cachedBus['progress'] ?? 0.0);
                    
                    // تحريك الباص بالسرعة الفعالة
                    $distanceMoved = $effectiveSpeedMps * $elapsedSec;
                    $movement = $service->moveAlongPolyline($polyline, $oldSegment, $oldProgress, $distanceMoved);
                    $busPos = ['lat' => $movement['lat'], 'lon' => $movement['lon']];
                    $busIndex = $movement['segment_index'];
                    $progress = $movement['progress'];
                    
                    $distanceToSource = $service->calculateRemainingDistanceWithProgress($polyline, $busIndex, $progress, $fromIndex);
                    
                    // الطرح البسيط لـ etaToSource
                    $etaToSource = max(0, $oldEtaToSource - $elapsedSec);
$cachedEtaToSource = $oldEtaToSource;

if ($elapsedSec >= $cachedEtaToSource) {

    $etaToSource = 0;
    $distanceToSource = 0;

    $cachedEtaToSource = $oldEtaToSource;
    $etaSourceDst = $oldEtaSourceDst;

    // كم ثانية مرت بعد وصول الباص للمصدر؟
    $overShootTime = max(0, $elapsedSec - $cachedEtaToSource);

    // حساب نقطة البداية للحركة الحالية للباص
    if (($cachedBus['bus_to_source_seconds'] ?? 0) == 0) {

        $startSegment = (int) $cachedBus['segment_index'];
        $startProgress = (float) $cachedBus['progress'];

    } else {

        $startSegment = $fromIndex;
        $startProgress = 0.0;
    }

    // حساب المسافة الحقيقية المتبقية حتى محطة الوجهة المحددة
    $distanceRemainingToDestination =
        $service->calculateRemainingDistanceWithProgress(
            $polyline,
            $startSegment,
            $startProgress,
            $destinationIndex
        );

    $effectiveOverShoot =
        min(
            $overShootTime,
            $etaSourceDst
        );

    if ($etaSourceDst > 0) {

        // نفس الكود الثاني حرفياً
        $dynamicSpeedMps =
            $distanceRemainingToDestination /
            $etaSourceDst;

        $distanceToMove =
            $effectiveOverShoot *
            $dynamicSpeedMps;

    } else {

        $distanceToMove = 0;
    }

    // تحريك الباص بناءً على السرعة المتوافقة ديناميكياً مع الوقت
    $movement =
        $service->moveAlongPolyline(
            $polyline,
            $startSegment,
            $startProgress,
            $distanceToMove
        );

    $busPos = [
        'lat' => $movement['lat'],
        'lon' => $movement['lon']
    ];

    $busIndex = $movement['segment_index'];
    $progress = $movement['progress'];

    // خصم الوقت المنقضي من وقت الرحلة للوجهة
    $etaSourceDst =
        max(
            0,
            $etaSourceDst - $effectiveOverShoot
        );

} else {

    $etaSourceDst = $oldEtaSourceDst;
}
                    
                    $etaTotal = $etaToSource + $etaSourceDst;
                    if ($etaTotal <= 0) continue;

                    /* -----------------alerts -------------------- */
                    $destinationAlerts = [];
                    $ToStation  = $this->cleanStationName($toStation->StationName) ;
                   
                    $destination10Key = "alert:{$busId}:{$toStation->id}:destination10";
                    if ( $etaTotal <= 10 && $etaTotal > 5 ) 
                    {
                         Redis::setex($destination10Key, 180, 1); 
                         $destinationAlerts[] = [ 'type' => 'destination_arriving_soon',
                          'message' => "الباص سيصل إلى محطة {$ToStation} خلال {$etaTotal} ثوان" ];
                    }
                    $destination5Key = "alert:{$busId}:{$toStation->id}:destination5";
                    if ( $etaTotal > 0 && $etaTotal <= 5 ) 
                    { 
                        Redis::setex($destination5Key, 180, 1);
                        $destinationAlerts[] = [ 'type' => 'destination_arriving_now',
                          'message' => "الباص سيصل إلى محطة {$ToStation} خلال {$etaTotal} ثوان" ];
                    }
                    $destinationArrivedKey = "alert:{$busId}:{$toStation->id}:destination_arrived"; 
                    if ( $etaTotal <= 1 && !Redis::exists($destinationArrivedKey) )
                    { 
                        Redis::setex($destinationArrivedKey, 300, 1);
                        $destinationAlerts[] = [ 'type' => 'destination_arrived', 
                         'message' => "وصل الباص إلى محطة {$ToStation}" ];
                    }

                    $alerts = [];
                    $FromStation  = $this->cleanStationName($fromStation->StationName) ;
                    $arrivedKey = "alert:{$busId}:{$fromStation->id}:arrived";
                    if ( $etaToSource <= 0 && !Redis::exists($arrivedKey))  
                    {
                         Redis::setex( $arrivedKey, 120, 1 );
                         $alerts[] = [ 'type' => 'arrived', 
                          'message' =>"وصل الباص إلى المحطة {$FromStation}" ];
                    }
                    $alertKey2 = "alert:{$busId}:{$fromStation->id}:10sec";
                    if ($etaToSource <= 10 && $etaToSource > 5  )
                    { 
                        Redis::setex( $alertKey2, 180, 1 ); 
                        $alerts[] = [ 'type' => 'arriving_soon',
                        'message' =>" الباص سيصل خلال {$etaToSource} ثوان الى المحطة {$FromStation} " ];
                    }
                    $alertKey = "alert:{$busId}:{$fromStation->id}:5sec";
                    if (  $etaToSource > 0 && $etaToSource <= 5)
                    {
                         Redis::setex( $alertKey, 60, 1 ); 
                         $alerts[] = [ 'type' => 'arriving_now',
                         'message' =>" الباص سيصل خلال {$etaToSource} ثوان الى المحطة {$FromStation} " ];
                    }
                    
                    $speedKmh = $effectiveSpeedMps * 3.6;
                    
                    $grouped[$key]['buses'][] = [ 
                        'bus_id' => $busId,
                        'position' => $busPos, 
                        'distance_to_source_m' => round($distanceToSource), 
                        'alerts' => array_merge($alerts, $destinationAlerts),
                        'eta' => [ 
                            'bus_to_source' => $service->formatDurationToMinSec($etaToSource), 
                            'source_to_destination' => $service->formatDurationToMinSec($etaSourceDst), 
                            'bus_to_destination' => $service->formatDurationToMinSec($etaTotal), 
                        ], 
                        'speed_kmh' => round($speedKmh), 
                        'bus_to_source_seconds' => (int) round($etaToSource),
                        'source_to_destination_seconds' => (int) round($etaSourceDst),
                        'bus_to_destination_seconds' => (int) round($etaTotal), 
                        'segment_index' => $busIndex, 
                        'progress' => $progress,
                        'effective_speed_mps' => $effectiveSpeedMps,
                    ]; 
                } 
            }

            /*
            ====================================
            CASE B: أول ريكويست (غير مخبأ)
            ====================================
            */
            else {

                $speeds = $service->getBusesSpeeds($buses->pluck('id')->toArray());

                $positions = $service->generateBusesOnPolylineBeforeFrom(
                    $polylineBefore,
                    $buses,
                    $speeds
                );

                $trips = Trip::where('route_id', $match->route_id)
                    ->whereIn('id', function ($q) use ($match) {
                        $q->select('trip_id')
                          ->from('bus_station_logs')
                          ->where('direction', $match->direction);
                    })
                    ->orderBy('startTime')
                    ->get();

                $source_to_destination = $service->etafromSourceToDestinationFromTrips(
                    $trips,
                    $request->time,
                    $fromStation->id,
                    $toStation->id,
                    $match->route_id,
                    $match->direction
                );

                foreach ($buses as $i => $bus) {

                    if (!isset($positions[$i])) continue;

                    $alreadyExists = collect($grouped[$key]['buses'])->contains('bus_id', $bus->id);
                    if ($alreadyExists) continue;

                    $busIndex = max(0, $fromIndex - (count($polylineBefore) - 1 - $positions[$i]['segment_index']));
                    $speed    = $positions[$i]['speed_kmh'] ?? null;
                    $progress = $positions[$i]['progress'] ?? 0.0;

                    $busPos = [
                        'lat' => $positions[$i]['lat'],
                        'lon' => $positions[$i]['lon'],
                    ];
                    
                    $distanceToSource = $service->calculateRemainingDistanceWithProgress(
                        $polyline,
                        $busIndex,
                        $progress,
                        $fromIndex
                    );

                    $etaToSource = $service->calculateEtaBusToSourceHistorical(
                        $busPos['lat'], $busPos['lon'],
                        $match->route_id, $match->direction,
                        $fromStation->id,
                        $stationsCache,
                        $polyline,
                        $avgTimes
                    );

                    $etaToDestinationTotal = $etaToSource + $source_to_destination;

                    $speedMps = ($speed * 1000) / 3600;
                    
                    $effectiveSpeedMps = ($etaToSource > 0) ? ($distanceToSource / $etaToSource) : $speedMps;
                    
                    $grouped[$key]['buses'][] = [
                        'bus_id'   => $bus->id,
                        'position' => [
                            'lat' => $busPos['lat'],
                            'lon' => $busPos['lon'],
                        ],
                        'distance_to_source_m' => round($distanceToSource),
                        'eta' => [
                            'bus_to_source'         => $service->formatDurationToMinSec($etaToSource),
                            'source_to_destination' => $service->formatDurationToMinSec($source_to_destination),
                            'bus_to_destination'    => $service->formatDurationToMinSec($etaToDestinationTotal),
                        ],
                        'speed_kmh' => $speed,
                        'speed_mps' => $speedMps,
                        'bus_to_source_seconds' => (int) round($etaToSource),
                        'source_to_destination_seconds' => (int) round($source_to_destination), 
                        'bus_to_destination_seconds'    => (int) round($etaToDestinationTotal), 
                        'segment_index'                 => $busIndex, 
                        'progress'                      => $progress,
                        'effective_speed_mps'           => $effectiveSpeedMps,
                    ];
                }
            }
        }

        foreach ($grouped as $key => $groupData) {

            [$routeId, $direction] = explode('_', $key, 2);

            $redisKey = "bus_sim:{$fromStation->id}:{$toStation->id}:{$routeId}:{$direction}";

            if (empty($groupData['buses'])) continue;

            $maxEta = collect($groupData['buses'])->map(function($bus){ 
                return ($bus['bus_to_source_seconds'] ?? 0) + ($bus['source_to_destination_seconds'] ?? 0); 
            })->max();

            $ttl = max(120, (int) $maxEta + 60);

            Redis::setex($redisKey, $ttl, json_encode([
                'saved_time'      => $request->time,
                'max_eta_seconds' => $maxEta,
                'buses'           => $groupData['buses'],
            ]));
        }

        return response()->json(array_values($grouped));
    }

    /**
     * حساب السرعة التاريخية من المصدر إلى الهدف (متر/ثانية)
     * تستخدم فقط لتحريك الباص على الخريطة، وليس لحساب الـ ETA
     */
    private function calculateHistoricalSpeedFromSourceToDestination(
        BusSimulationService $service,
        $match,
        $fromStationId,
        $toStationId,
        $avgTimes,
        $stationsCache,
        $polyline
    ): float {
        $fromIndex = null;
        $toIndex = null;
        
        foreach ($stationsCache as $station) {
            if ($station->id == $fromStationId) {
                $fromIndex = $station->polyline_index;
            }
            if ($station->id == $toStationId) {
                $toIndex = $station->polyline_index;
            }
        }
        
        if ($fromIndex === null || $toIndex === null || $fromIndex >= $toIndex) {
            return 8.33;
        }
        
        $totalDistance = 0;
        for ($i = $fromIndex; $i < $toIndex; $i++) {
            $totalDistance += $service->haversine(
                ['lat' => $polyline[$i]['lat'], 'lon' => $polyline[$i]['lon']],
                ['lat' => $polyline[$i+1]['lat'], 'lon' => $polyline[$i+1]['lon']]
            );
        }
        
        $expectedTime = 0;
        $startOrder = null;
        $endOrder = null;
        
        foreach ($stationsCache as $station) {
            if ($station->id == $fromStationId) {
                $startOrder = $station->station_order;
            }
            if ($station->id == $toStationId) {
                $endOrder = $station->station_order;
            }
        }
        
        if ($startOrder !== null && $endOrder !== null && $startOrder < $endOrder) {
            for ($order = $startOrder; $order < $endOrder; $order++) {
                $key = $match->route_id . '_' . $match->direction . '_' . $order . '_' . ($order + 1);
                $expectedTime += $avgTimes[$key] ?? 60;
            }
        }
        
        if ($expectedTime > 0 && $totalDistance > 0) {
            return $totalDistance / $expectedTime;
        }
        
        return 8.33;
    }

    private function cleanStationName($name)
    {
        $name = trim($name);
        
        if (mb_substr($name, 0, 1) === 'ذ') {
            $name = mb_substr($name, 1);
        }
        if (mb_substr($name, 0, 2) === 'اي' || mb_substr($name, 0, 2) === 'أي') {
            $name = mb_substr($name, 2);
        }
        
        $name = trim($name);
        
        if (mb_substr($name, -2) === ' ذ') {
            $name = mb_substr($name, 0, -2);
        } elseif (mb_substr($name, -1) === 'ذ') {
            $name = mb_substr($name, 0, -1);
        }
        
        if (mb_substr($name, -3) === ' اي') {
            $name = mb_substr($name, 0, -3);
        } elseif (mb_substr($name, -2) === 'اي' || mb_substr($name, -2) === 'أي') {
            $name = mb_substr($name, 0, -2);
        }
        
        return trim($name);
    }

    public function getBusTracking(Request $request)
    {
        $bus = Bus::where('uuid', $request->uuid)->first();

        if (!$bus) {
            return response()->json(['error' => 'Bus not found'], 404);
        }

        $trackings = BusTracking::where('bus_id', $bus->id)
            ->orderBy('time')
            ->get(['time', 'longitude', 'latitude', 'altitude', 'speed', 'ignition']);

        return response()->json($trackings);
    }
}