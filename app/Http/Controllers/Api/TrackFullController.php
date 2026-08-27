<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Route ;
use App\Models\Bus ;
use App\Services\TrackFullService ;
use App\Models\BusStationLog;
use App\Models\Station;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use App\Models\BusTracking ;


class TrackFullController extends Controller
{
    /*
    private function formatDuration($start, $end)
    {
        $start = Carbon::parse($start);
        $end   = Carbon::parse($end);
    
        $diffSeconds = $start->diffInSeconds($end);
    
        $hours   = floor($diffSeconds / 3600);
        $minutes = floor(($diffSeconds % 3600) / 60);
        $seconds = $diffSeconds % 60;
    
        return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
    }
    
    private function isValidRow($row)
    {
        if (Carbon::parse($row->Time)->year < 2000) {
            return false;
        }
        if ($row->Latitude < 33 || $row->Latitude > 35) return false;
        if ($row->Longitude < 35 || $row->Longitude > 37) return false;
        if ($row->Latitude > $row->Longitude) return false;
    
        return true;
    }
    
    public function weeklyStopsReport()
    {
        // اجلب كل البيانات مرتبة حسب الباص ثم الوقت (بدون تقسيم مسبق حسب اليوم)
        $data = DB::table('bus_trackings')
            ->orderBy('bus_id')
            ->orderBy('Time')
            ->get();
    
        $maxGapSeconds      = 600;   // 10 دقائق - أقصى فجوة مسموحة بين قراءتين لنفس التوقف (انقطاع GPS بعدها يقفل التوقف)
        $maxStopSeconds     = 7200;  // 2 ساعة - أي توقف أطول من هيك بيتم استبعاده من التقرير (غالبًا خطأ بيانات)
    
        $reportByDay  = []; // [day][bus_id] => report
        $currentStop  = []; // [bus_id] => توقف مفتوح حاليًا
        $lastRowTime  = []; // [bus_id] => آخر وقت قراءة صالحة لأي باص
    
        foreach ($data as $row) {
    
            if (!$this->isValidRow($row)) continue;
    
            $busId   = $row->bus_id;
            $rowTime = Carbon::parse($row->Time);
            $day     = $rowTime->toDateString();
            $hour    = $rowTime->hour;
    
            // إذا فيه فجوة زمنية كبيرة (انقطاع بيانات) عن آخر قراءة، اقفل أي توقف مفتوح
            if (isset($lastRowTime[$busId])) {
                $gap = $lastRowTime[$busId]->diffInSeconds($rowTime);
                if ($gap > $maxGapSeconds && isset($currentStop[$busId])) {
                    $this->closeStop($currentStop, $busId, $reportByDay, $maxStopSeconds);
                }
            }
            $lastRowTime[$busId] = $rowTime;
    
            // نسمح فقط بالتوقفات من الساعة 6 صباحًا وما بعدها
            if ($hour < 6) continue;
    
            $isStopped = ($row->Speed == 0 && $row->Ignition == 0);
    
            if ($isStopped) {
    
                if (!isset($currentStop[$busId])) {
                    $currentStop[$busId] = [
                        'start_time' => $row->Time,
                        'latitude'   => $row->Latitude,
                        'longitude'  => $row->Longitude,
                    ];
                }
    
                $currentStop[$busId]['end_time'] = $row->Time;
    
            } else {
    
                if (isset($currentStop[$busId])) {
                    $this->closeStop($currentStop, $busId, $reportByDay, $maxStopSeconds);
                }
            }
        }
    
        // إغلاق أي توقفات ما زالت مفتوحة بنهاية كل البيانات
        foreach (array_keys($currentStop) as $busId) {
            $this->closeStop($currentStop, $busId, $reportByDay, $maxStopSeconds);
        }
    
        // ترتيب الأيام وحساب عدد التوقفات وتحويل النتيجة لمصفوفة نهائية
        ksort($reportByDay);
    
        $finalReport = [];
        foreach ($reportByDay as $day => $busesReport) {
            foreach ($busesReport as $busId => $report) {
                $busesReport[$busId]['total_stops'] = count($report['stops']);
            }
            $finalReport[] = array_values($busesReport);
        }
    
        return response()->json($finalReport);
    }
    
    
     //يقفل التوقف الحالي المفتوح لباص معيّن ويضيفه للتقرير حسب يوم بدايته
     //مع استبعاد التوقفات الطويلة جدًا (أطول من $maxStopSeconds)
    
    private function closeStop(&$currentStop, $busId, &$reportByDay, $maxStopSeconds)
    {
        if (!isset($currentStop[$busId])) return;
    
        $stop = $currentStop[$busId];
    
        $start = Carbon::parse($stop['start_time']);
        $end   = Carbon::parse($stop['end_time']);
        $durationSeconds = $start->diffInSeconds($end);
    
        // استبعاد التوقفات الطويلة جدًا (غالبًا خطأ بيانات أو انقطاع تشغيل)
        if ($durationSeconds > $maxStopSeconds) {
            unset($currentStop[$busId]);
            return;
        }
    
        $stop['duration'] = $this->formatDuration(
            $stop['start_time'],
            $stop['end_time']
        );
    
        $startDay = $start->toDateString();
    
        if (!isset($reportByDay[$startDay][$busId])) {
            $reportByDay[$startDay][$busId] = [
                'bus_id'      => $busId,
                'day'         => $startDay,
                'total_stops' => 0,
                'stops'       => []
            ];
        }
    
        $reportByDay[$startDay][$busId]['stops'][] = $stop;
    
        unset($currentStop[$busId]);
    }
*/

    //

    public function weeklyDelayReport()
{
    // نجلب كل الأيام الموجودة في البيانات
    $days = DB::table('bus_trackings')
        ->select(DB::raw('DATE(Time) as day'))
        ->groupBy('day')
        ->orderBy('day')
        ->get();

    $finalReport = [];

    foreach ($days as $dayObj) {

        $day = $dayObj->day;

        if( Carbon::parse($day)->lessThan(Carbon::parse('2000-01-01')))
              continue ;

        // وقت بدء الدوام
        $workStart = Carbon::parse("$day 07:00:00");

        // نجلب كل الباصات الموجودة في هذا اليوم
        $buses = DB::table('bus_trackings')
            ->whereDate('Time', $day)
            ->select('bus_id')
            ->groupBy('bus_id')
            ->get();

        $dailyReport = [];

        foreach ($buses as $bus) {

            $busId = $bus->bus_id;

            // أول حركة للباص بعد الساعة 6 الصبح
            $firstMovement = DB::table('bus_trackings')
                ->where('bus_id', $busId)
                ->whereDate('Time', $day)
                ->where('Speed', '>', 0)
                ->whereTime('Time', '>=', '06:00:00')
                ->orderBy('Time', 'asc')
                ->first();

            if (!$firstMovement) {
                $dailyReport[] = [
                    "bus_id" => $busId,
                    "day" => $day,
                    "status" => "no_movement",
                    "first_movement" => null,
                    "delay" => null,
                    "message" => "لم يتم تسجيل أي حركة بعد الساعة 6 صباحاً"
                ];
                continue;
            }

            $firstMoveTime = Carbon::parse($firstMovement->Time);

            // حساب التأخير
            if ($firstMoveTime->greaterThan($workStart)) {

                $delaySeconds = $firstMoveTime->diffInSeconds($workStart);

                $dailyReport[] = [
                    "bus_id" => $busId,
                    "day" => $day,
                    "status" => "delayed",
                    "first_movement" => $firstMoveTime->toDateTimeString(),
                    "delay" => gmdate("H:i:s", $delaySeconds)
                ];

            } else {

                $dailyReport[] = [
                    "bus_id" => $busId,
                    "day" => $day,
                    "status" => "on_time",
                    "first_movement" => $firstMoveTime->toDateTimeString(),
                    "delay" => "00:00:00"
                ];
            }
        }

        $finalReport[] = $dailyReport;
    }

    return response()->json($finalReport);
}



   

    public function simulateAllRoutes(Request $request, TrackFullService $service)
    {
        $currentTimeString = Carbon::now()->format('H:i:s');
        $currentHour       = (int) Carbon::now()->format('H');

        $routes = \App\Models\Route::all();
        $result = [];

        foreach ($routes as $route) {

                 // الباصات النشطة
                 $buses = Bus::where('route_id', $route->id)
                 ->where('status', 'active')
                 ->limit(16)
                 ->get();

                 $half = (int) ceil($buses->count()/2) ;
                 $busesByDirection = 
                 [
                    "ذهاب" => $buses->slice(0,$half)->values(),
                 "إياب"  => $buses->slice($half)->values(),
                 ]  ;

            foreach (['ذهاب', 'إياب'] as $direction) {

                $key = $route->id . '_' . $direction;

                /*

                // نهاية الدوام
                $routeEndHours = [2 => 17, 1 => 19, 3 => 21];
                if (isset($routeEndHours[$route->id]) && $currentHour >= $routeEndHours[$route->id]) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'message'    => 'انتهى الدوام ولا توجد رحلات متاحة على هذا المسار',
                        'buses'      => [],
                    ];
                    continue;
                }

                */

                $buses = $busesByDirection[$direction] ;

                if ($buses->isEmpty()) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'message'    => 'لا توجد باصات نشطة على هذا المسار حالياً',
                        'buses'      => [],
                    ];
                    continue;
                }

                // تحميل KML
                $polyline = $service->getPolylineFromKmlFile(
                    $service->getKmlFile($route->id, $direction)
                );

                if (empty($polyline)) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'message'    => 'لا يمكن تحميل مسار KML لهذا الخط',
                        'buses'      => [],
                    ];
                    continue;
                }

                // محطة الهدف (آخر محطة)
                $lastLog = BusStationLog::where('route_id', $route->id)
                    ->where('direction', $direction)
                    ->orderByDesc('station_order')
                    ->first();

                if (!$lastLog) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'message'    => 'لا توجد محطات مسجلة لهذا المسار',
                        'buses'      => [],
                    ];
                    continue;
                }

                $destinationStation = Station::find($lastLog->station_id);
                if (!$destinationStation) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'message'    => 'محطة الهدف غير موجودة',
                        'buses'      => [],
                    ];
                    continue;
                }

                // موقع محطة الهدف على الـ polyline
                $destinationIndex = $service->findClosestPointIndex(
                    $polyline,
                    ['lat' => $destinationStation->Latitude, 'lon' => $destinationStation->Longitude]
                );

                // قراءة الكاش
                $redisKey   = "track_full:{$route->id}:{$direction}";
                $raw        = Redis::get($redisKey);
                $cachedData = null;
                $elapsedSec = 0;

                if ($raw) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded['buses'])) {

                        $savedTime = $decoded['saved_time'] ?? null;

                        if ($savedTime) {
                            try {
                                $secSaved   = Carbon::createFromFormat('H:i:s', $savedTime)->secondsSinceMidnight();
                                $secCurrent = Carbon::createFromFormat('H:i:s', $currentTimeString)->secondsSinceMidnight();
                                $elapsedSec = max(0, $secCurrent - $secSaved);
                            } catch (\Throwable $e) {
                                $elapsedSec = 0;
                            }
                        }

                        if (!empty($decoded['trip_ended'])) {
                            $cachedData = $decoded;
                        } elseif ($elapsedSec > 0 && $elapsedSec < ($decoded['max_eta_seconds'] ?? 0)) {
                            $cachedData = $decoded;
                        }
                    }
                }

                // نتيجة المسار
                if (!isset($result[$key])) {
                    $result[$key] = [
                        'route_id'   => $route->id,
                        'route_name' => $route->RouteName,
                        'direction'  => $direction,
                        'buses'      => [],
                    ];
                }

                // ================================
                //        1) تتبع من الكاش
                // ================================
                if ($cachedData) {

                    foreach ($cachedData['buses'] as $cachedBus) {

                        $busId = $cachedBus['bus_id'];

                        // الرحلة منتهية
                        if (!empty($cachedBus['trip_ended'])) {
                            $result[$key]['buses'][] = $cachedBus;
                            continue;
                        }

                        $oldEtaToDestination = (float) ($cachedBus['bus_to_destination_seconds'] ?? 0);

                        $effectiveSpeedMps = (float) ($cachedBus['effective_speed_mps'] ??
                            (($cachedBus['speed_kmh'] ?? 30) * 1000 / 3600));

                        $oldSegment  = (int) ($cachedBus['segment_index'] ?? 0);
                        $oldProgress = (float) ($cachedBus['progress'] ?? 0.0);

                        // الحركة حسب الزمن المنقضي
                        $distanceMoved = $effectiveSpeedMps * $elapsedSec;

                        $movement = $service->moveAlongPolyline(
                            $polyline,
                            $oldSegment,
                            $oldProgress,
                            $distanceMoved
                        );

                        $busIndex = $movement['segment_index'];
                        $progress = $movement['progress'];

                        // المسافة المتبقية
                        $distanceToDestination = $service->calculateRemainingDistanceWithProgress(
                            $polyline,
                            $busIndex,
                            $progress,
                            $destinationIndex
                        );

                        // ETA الجديد
                        $etaToDestination = max(0, $oldEtaToDestination - $elapsedSec);

                        // وصل للهدف
                        if ($distanceToDestination <= 1 || $etaToDestination <= 0 || $busIndex >= $destinationIndex) {

                            $busIndex = $destinationIndex;
                            $progress = 0.0;

                            $movement['lat'] = $polyline[$destinationIndex]['lat'];
                            $movement['lon'] = $polyline[$destinationIndex]['lon'];

                            $result[$key]['buses'][] = [
                                'bus_id'   => $busId,
                                'position' => [
                                    'lat' => $movement['lat'],
                                    'lon' => $movement['lon'],
                                ],
                                'distance_to_destination_m'   => 0,
                                'eta' => [
                                    'bus_to_destination' => '00:00:00',
                                ],
                                'speed_kmh'                 => 0,
                                'bus_to_destination_seconds' => 0,
                                'segment_index'              => $busIndex,
                                'progress'                   => $progress,
                                'effective_speed_mps'        => 0.0,
                                'trip_ended'                 => true,
                            ];

                            continue;
                        }

                        // سرعة جديدة
                        $speedKmh = $effectiveSpeedMps * 3.6;

                        $result[$key]['buses'][] = [
                            'bus_id'   => $busId,
                            'position' => [
                                'lat' => $movement['lat'],
                                'lon' => $movement['lon'],
                            ],
                            'distance_to_destination_m'   => round($distanceToDestination),
                            'eta' => [
                                'bus_to_destination' => $service->formatDurationToMinSec($etaToDestination),
                            ],
                            'speed_kmh'                 => round($speedKmh),
                            'bus_to_destination_seconds' => (int) round($etaToDestination),
                            'segment_index'              => $busIndex,
                            'progress'                   => $progress,
                            'effective_speed_mps'        => $effectiveSpeedMps,
                        ];
                    }

                }

                // ================================
                //        2) توليد أولي + حساب ETA
                // ================================
                else {

                    // سرعات الباصات
                    $speeds = $service->getBusesSpeeds($buses->pluck('id')->toArray());

                    // توليد أولي على كامل المسار
                    $positions = $service->generateBusesOnFullPolyline(
                        $polyline,
                        $buses,
                        $speeds
                    );

                    // تحميل محطات المسار
                    $stationsCache = BusStationLog::where('route_id', $route->id)
                        ->where('direction', $direction)
                        ->orderBy('station_order')
                        ->get()
                        ->map(function ($log) use ($service, $polyline) {
                            $station = Station::find($log->station_id);
                            if (!$station) return null;
                            $station->station_order = $log->station_order;
                            $station->polyline_index = $service->findClosestPointIndex(
                                $polyline,
                                ['lat' => $station->Latitude, 'lon' => $station->Longitude]
                            );
                            return $station;
                        })
                        ->filter()
                        ->values();

                    $stationIds = $stationsCache->pluck('id')->toArray();

                    // متوسط أزمنة المقاطع
                    $avgTimes = $service->preloadAvgSegmentTimesForRoute(
                        $route->id,
                        $direction,
                        $stationIds
                    );

                    // حساب لكل باص
                    foreach ($buses as $i => $bus) {

                        if (!isset($positions[$i])) continue;

                        $busPos = [
                            'lat' => $positions[$i]['lat'],
                            'lon' => $positions[$i]['lon'],
                        ];

                        $busIndex = $positions[$i]['segment_index'] ?? 0;
                        $progress = $positions[$i]['progress'] ?? 0.0;
                        $speed    = $positions[$i]['speed_kmh'] ?? ($speeds[$bus->id] ?? 30);

                        // المسافة المتبقية
                        $distanceToDestination = $service->calculateRemainingDistanceWithProgress(
                            $polyline,
                            $busIndex,
                            $progress,
                            $destinationIndex
                        );

                        // ETA كامل
                        $etaToDestination = $service->calculateEtaBusToDestinationFull(
                            $busPos['lat'],
                            $busPos['lon'],
                            $route->id,
                            $direction,
                            $destinationStation->id,
                            $stationsCache,
                            $polyline,
                            $avgTimes
                        );

                        $speedMps = ($speed * 1000) / 3600;

                        $effectiveSpeedMps = ($etaToDestination > 0)
                            ? ($distanceToDestination / $etaToDestination)
                            : $speedMps;

                        $result[$key]['buses'][] = [
                            'bus_id'   => $bus->id,
                            'position' => [
                                'lat' => $busPos['lat'],
                                'lon' => $busPos['lon'],
                            ],
                            'distance_to_destination_m'   => round($distanceToDestination),
                            'eta' => [
                                'bus_to_destination' => $service->formatDurationToMinSec($etaToDestination),
                            ],
                            'speed_kmh'                 => $speed,
                            'speed_mps'                 => $speedMps,
                            'bus_to_destination_seconds' => (int) round($etaToDestination),
                            'segment_index'              => $busIndex,
                            'progress'                   => $progress,
                            'effective_speed_mps'        => $effectiveSpeedMps,
                        ];
                    }
                }

                // ================================
                //        حفظ الكاش
                // ================================
                if (!empty($result[$key]['buses'])) {

                    $allEnded = collect($result[$key]['buses'])
                        ->every(fn($b) => !empty($b['trip_ended']));

                    if ($allEnded) {
                        Redis::set("track_full_trip_ended:{$route->id}:{$direction}", 1);
                        Redis::setex($redisKey, 300, json_encode([
                            'saved_time'      => $currentTimeString,
                            'max_eta_seconds' => 9999,
                            'trip_ended'      => true,
                            'buses'           => $result[$key]['buses'],
                        ]));
                    } else {
                        $maxEta = collect($result[$key]['buses'])
                            ->map(fn($bus) => ($bus['bus_to_destination_seconds'] ?? 0))
                            ->max();

                        $ttl = max(120, (int) $maxEta + 60);

                        Redis::setex($redisKey, $ttl, json_encode([
                            'saved_time'      => $currentTimeString,
                            'max_eta_seconds' => $maxEta,
                            'buses'           => $result[$key]['buses'],
                        ]));
                    }
                }
            }
        }

        return response()->json(array_values($result));
    }

    
                    /*
    public function getActiveBuses(TrackFullService $service)
{
    $routes = Route::all();

    $result = [];

    foreach ($routes as $route) {

        foreach (['ذهاب','إياب'] as $direction) {

            $buses = Bus::where('route_id',$route->id)
                ->where('status','active')
                ->limit(5)
                ->get();

            if ($buses->isEmpty()) {
                continue;
            }

            $polyline = $service->getPolylineFromKmlFile(
                $service->getKmlFile($route->id,$direction)
            );

            if (count($polyline) < 2) {
                continue;
            }

            $speeds = $service->getBusesSpeeds(
                $buses->pluck('id')->toArray()
            );

            $positions = $service->generateBusesOnFullPolyline(
                $polyline,
                $buses,
                $speeds
            );

            $items = [];

            foreach ($buses as $i => $bus) {

                if (!isset($positions[$i])) {
                    continue;
                }

                $items[] = [
                    'bus_id' => $bus->id,

                    'position' => [
                        'lat' => $positions[$i]['lat'],
                        'lon' => $positions[$i]['lon'],
                    ],

                    'segment_index' => $positions[$i]['segment_index'],
                    'progress' => $positions[$i]['progress'],

                    'speed_kmh' => $positions[$i]['speed_kmh'],
                ];
            }

            $result[] = [
                'route_id' => $route->id,
                'route_name' => $route->RouteName,
                'direction' => $direction,
                'buses' => $items,
            ];
        }
    }

    return response()->json($result);
}


*/
}
