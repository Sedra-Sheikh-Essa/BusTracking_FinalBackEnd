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
use Illuminate\Support\Facades\Log;
use App\Services\TrafficPredictionService ;
use App\Models\Route ;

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

        // 🧹 مسح أقفال الإشعارات المخزنة في Redis لإتاحة استلام التنبيهات مع كل طلب محاكاة جديد
        $busesToClear = Bus::get();
        foreach ($busesToClear as $bus) {
            Redis::del("alert:{$bus->id}:{$fromStation->id}:approaching");
            Redis::del("alert:{$bus->id}:{$fromStation->id}:arriving");
            Redis::del("alert:{$bus->id}:{$fromStation->id}:arrived");

            Redis::del("alert:{$bus->id}:{$toStation->id}:approaching");
            Redis::del("alert:{$bus->id}:{$toStation->id}:arriving");
            Redis::del("alert:{$bus->id}:{$toStation->id}:arrived");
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
/*
            $currentHour = (int) Carbon::createFromFormat('H:i:s', $request->time)->format('H');
            $routeEndHours = [ 2 => 17, 1 => 19, 3 => 21 ];

            if (isset($routeEndHours[$match->route_id]) && $currentHour >= $routeEndHours[$match->route_id]) {
                $grouped[$key] = [
                    'route_id' => $match->route_id,
                    'route_name' => $match->route_name,
                    'direction' => $match->direction,
                    'message' => 'انتهى الدوام ولا توجد رحلات متاحة على هذا المسار',
                    'buses' => [],
                ];
                continue;
            }
 */
            $redisKey = "bus_sim:{$fromStation->id}:{$toStation->id}:{$match->route_id}:{$match->direction}";
            $cachedData = null;
            $elapsedSec = 0;

            $raw = Redis::get($redisKey);

            if ($raw) {
                $decoded = json_decode($raw, true);

                if (is_array($decoded) && !empty($decoded['buses'])) {
                    $savedTime = $decoded['saved_time'] ?? null;

                    if ($savedTime) {
                        try {
                            $secSaved = Carbon::createFromFormat('H:i:s', $savedTime)->secondsSinceMidnight();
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

            $destinationIndex = $service->findClosestPointIndex(
                $polyline,
                ['lat' => $toStation->Latitude, 'lon' => $toStation->Longitude]
            );

            if ($destinationIndex <= $fromIndex) {
                $grouped[$key] = [
                    'route_id' => $match->route_id,
                    'route_name' => $match->route_name,
                    'direction' => $match->direction,
                    'message' => 'الوجهة قبل المصدر على هذا المسار، يرجى اختيار وجهة صحيحة',
                    'buses' => [],
                ];
                continue;
            }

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

            $stationsCache = BusStationLog::with('station')
                ->where('route_id', $match->route_id)
                ->where('direction', $match->direction)
                ->orderBy('station_order')
                ->get()
                ->map(function ($log) use ($service, $polyline, $match) {
                    $station = $log->station;
                    if (!$station) return null;
                    $station->station_order = $log->station_order;
                    $station->polyline_index = $service->findClosestPointIndex(
                        $polyline,
                        ['lat' => $station->Latitude, 'lon' => $station->Longitude]
                    );
                    $station->stop_duration = $service->convertStopDurationToSeconds(
                        $log->stop_duration
                    );
                    return $station;
                })
                ->filter()
                ->values();

            $stationIds = $stationsCache->pluck('id')->toArray();
            $avgTimes = $service->preloadAvgSegmentTimesForRoute($match->route_id, $match->direction, $stationIds);

            $trips = Trip::where('route_id', $match->route_id)
                ->whereIn('id', function ($q) use ($match) {
                    $q->select('trip_id')
                      ->from('bus_station_logs')
                      ->where('direction', $match->direction);
                })
                ->orderBy('startTime')
                ->get();

            $totalEta = $service->etafromSourceToDestinationFromTrips(
                $trips,
                $request->time,
                $fromStation->id,
                $toStation->id,
                $match->route_id,
                $match->direction
            );

            $stopScheduleFull = $service->getStationsStopDurations(
                $trips,
                $request->time,
                $match->route_id,
                $match->direction
            );

            $selectedTrip = $service->getSelectedTrip($trips, $request->time);
            $tripStartTime = is_array($selectedTrip)
                ? ($selectedTrip['trips']->first()?->startTime ?? $request->time)
                : ($selectedTrip?->startTime ?? $request->time);

            $distanceSourceToDestination = $service->calculateRemainingDistanceWithProgress(
                $polyline,
                $fromIndex,
                0,
                $destinationIndex
            );

            $pureMovingTime = max(
                1,
                $totalEta - array_sum(
                    array_column($stopScheduleFull, 'stop_duration')
                )
            );
            $sourceEffectiveSpeedMps = $distanceSourceToDestination / $pureMovingTime;

            if ($cachedData) {
                $tripStartTime       = $cachedData['trip_start_time'] ?? $tripStartTime;
                $totalEta            = $cachedData['total_eta'] ?? $totalEta;
                $stopScheduleFull    = $cachedData['stop_schedule'] ?? $stopScheduleFull;
                $sourceEffectiveSpeedMps = $cachedData['source_effective_speed_mps'] ?? $sourceEffectiveSpeedMps;

                foreach ($cachedData['buses'] as $cachedBus) {
                    $busId = $cachedBus['bus_id'];

                    $stopSchedule      = $cachedBus['stop_schedule'] ?? [];
                    $isStopped         = (bool) ($cachedBus['is_stopped'] ?? false);
                    $stopRemaining     = (float) ($cachedBus['stop_remaining'] ?? 0);
                    $currentStopStation= $cachedBus['stop_station_id'] ?? null;
                    $lastStationId     = $cachedBus['last_station_id'] ?? null;
                    $arrivedDestination = (bool) ($cachedBus['arrived_destination'] ?? false);

                    $passedSource      = (bool) ($cachedBus['passed_source'] ?? false);

                    $oldEtaSourceDst   = (float) $cachedBus['source_to_destination_seconds'];
                    $oldEtaToSource    = (float) $cachedBus['bus_to_source_seconds'];
                    $effectiveSpeedMps = (float) ($cachedBus['effective_speed_mps'] ?? ($cachedBus['speed_kmh'] * 1000 / 3600));

                    $oldSegment        = (int) ($cachedBus['segment_index'] ?? 0);
                    $oldProgress       = (float) ($cachedBus['progress'] ?? 0.0);

                    $lastSegment       = (int) ($cachedBus['last_segment'] ?? $oldSegment);
                    $oldSegment        = max($oldSegment, $lastSegment);

                    $sourceEffectiveSpeedMps = (float) ($cachedBus['source_effective_speed_mps'] ?? $sourceEffectiveSpeedMps);

                    $stoppedSeconds = 0;
                    if ($isStopped) {
                        $originalRemaining = $stopRemaining;
                        if ($elapsedSec >= $originalRemaining) {
                            $stoppedSeconds = $originalRemaining;
                            $isStopped = false;
                            $lastStationId = $currentStopStation;
                            $currentStopStation = null;
                            $stopRemaining = 0;
                        } else {
                            $stopRemaining -= $elapsedSec;
                            $stoppedSeconds = $elapsedSec;
                        }
                    }

                    $distToSource = $service->calculateRemainingDistanceWithProgress(
                        $polyline,
                        $oldSegment,
                        $oldProgress,
                        $fromIndex
                    );

                    if (!$isStopped && $oldEtaToSource > 0) {
                        $effectiveSpeedMps = $distToSource / $oldEtaToSource;
                    }

                    $etaToSource = max(0, $oldEtaToSource - $elapsedSec);
                    $timeAfterSource = max(0, $elapsedSec - $oldEtaToSource);

                    $etaSourceDst = ($oldEtaToSource <= $elapsedSec)
                        ? max(0, $oldEtaSourceDst - $timeAfterSource)
                        : $oldEtaSourceDst;

                    $etaTotal = $etaToSource + $etaSourceDst;

                    $busPos   = null;
                    $busIndex = 0;
                    $progress = 0.0;

                    if ($isStopped) {
                        $stationPos = null;
                        if ($currentStopStation) {
                            foreach ($stationsCache as $st) {
                                if ($st->id == $currentStopStation) {
                                    $stationPos = ['lat' => $st->Latitude, 'lon' => $st->Longitude];
                                    $busIndex   = $st->polyline_index;
                                    $progress   = 0.0;
                                    break;
                                }
                            }
                        }
                        $busPos = $stationPos ?? [
                            'lat' => $polyline[min($oldSegment, count($polyline)-1)]['lat'],
                            'lon' => $polyline[min($oldSegment, count($polyline)-1)]['lon'],
                        ];
                    } else {
                        $timeBeforeSource        = min($elapsedSec, $oldEtaToSource);
                        $timeAfterSourceEffective= max(0, $elapsedSec - $oldEtaToSource);

                        $timeAfterSourceEffective = max(0, $timeAfterSourceEffective - $stoppedSeconds);

                        if ($oldSegment < $fromIndex && !$passedSource) {
                            // حركة قبل المصدر
                            $distanceMovedBefore = $effectiveSpeedMps * $timeBeforeSource;
                            $remainingToSource   = $service->calculateRemainingDistanceWithProgress(
                                $polyline, $oldSegment, $oldProgress, $fromIndex
                            );

                            if ($etaToSource > 0) {
                                $maxDistance         = max(0, $remainingToSource - 0.5);
                                $distanceMovedBefore = min($distanceMovedBefore, $maxDistance);
                            } else {
                                $distanceMovedBefore = min($distanceMovedBefore, $remainingToSource);
                            }

                            $movement = $service->moveAlongPolyline(
                                $polyline,
                                $oldSegment,
                                $oldProgress,
                                $distanceMovedBefore
                            );
                            $busPos   = ['lat' => $movement['lat'], 'lon' => $movement['lon']];
                            $busIndex = $movement['segment_index'];
                            $progress = $movement['progress'];

                            if ($busIndex >= $fromIndex || $etaToSource <= 0) {
                                $passedSource = true;

                                if ($oldSegment < $fromIndex) {
                                    $busPos = [
                                        'lat' => $polyline[$fromIndex]['lat'],
                                        'lon' => $polyline[$fromIndex]['lon']
                                    ];
                                    $busIndex = $fromIndex;
                                    $progress = 0.0;
                                }

                                if ($timeAfterSourceEffective > 0) {
                                    $remainingDistanceToDest = $service->calculateRemainingDistanceWithProgress(
                                        $polyline,
                                        $oldSegment,
                                        $oldProgress,
                                        $destinationIndex
                                    );

                                    $speedAfterSrc = ($oldEtaSourceDst > 0 && $remainingDistanceToDest > 0)
                                        ? ($remainingDistanceToDest / $oldEtaSourceDst)
                                        : $sourceEffectiveSpeedMps;

                                    $movementTime = max(0, $timeAfterSourceEffective - $stoppedSeconds);
                                    $distanceMoved = (!$isStopped) ? $speedAfterSrc * $movementTime : 0;

                                    $movement = $service->moveAlongPolyline(
                                        $polyline,
                                        $busIndex,
                                        $progress,
                                        $distanceMoved
                                    );

                                    $busPos = [
                                        'lat' => $movement['lat'],
                                        'lon' => $movement['lon']
                                    ];
                                    $busIndex = $movement['segment_index'];
                                    $progress = $movement['progress'];
                                }
                            }
                        } else {
                            // ==========================================
                            // الباص بعد المصدر (الحركة من الموقع المخزن)
                            // ==========================================
                            $remainingDistanceToDest = $service->calculateRemainingDistanceWithProgress(
                                $polyline,
                                $oldSegment,
                                $oldProgress,
                                $destinationIndex
                            );

                            $speedAfterSrc = ($oldEtaSourceDst > 0 && $remainingDistanceToDest > 0)
                                ? ($remainingDistanceToDest / $oldEtaSourceDst)
                                : $sourceEffectiveSpeedMps;

                            $movementTime = max(0, $timeAfterSourceEffective - $stoppedSeconds);
                            $distanceMoved = 0;
                            if (!$isStopped && $movementTime > 0) {
                                $distanceMoved = $speedAfterSrc * $movementTime;
                            }

                            Log::info('Before moveAlongPolyline (after source)', [
                                'bus_id' => $busId,
                                'oldSegment' => $oldSegment,
                                'oldProgress' => $oldProgress,
                                'destinationIndex' => $destinationIndex,
                                'distanceMoved' => $distanceMoved,
                                'remainingDistance' => $remainingDistanceToDest,
                                'elapsedSec' => $elapsedSec,
                                'timeAfterSourceEffective' => $timeAfterSourceEffective,
                                'stoppedSeconds' => $stoppedSeconds,
                            ]);

                            $startSegment = max($oldSegment, $fromIndex);
                            $startProgress = ($startSegment == $oldSegment) ? $oldProgress : 0.0;

                            $movement = $service->moveAlongPolyline(
                                $polyline,
                                $startSegment,
                                $startProgress,
                                $distanceMoved
                            );

                            Log::info('After moveAlongPolyline (after source)', [
                                'bus_id' => $busId,
                                'movement' => $movement,
                            ]);

                            if ($movement['segment_index'] < $fromIndex && $passedSource) {
                                $movement['segment_index'] = $fromIndex;
                                $movement['progress'] = 0.0;
                                $movement['lat'] = $polyline[$fromIndex]['lat'];
                                $movement['lon'] = $polyline[$fromIndex]['lon'];
                            }

                            $busPos   = ['lat' => $movement['lat'], 'lon' => $movement['lon']];
                            $busIndex = $movement['segment_index'];
                            $progress = $movement['progress'];

                            $remainingDestination = $service->calculateRemainingDistanceWithProgress(
                                $polyline,
                                $busIndex,
                                $progress,
                                $destinationIndex
                            );

                            if ($remainingDestination <= 3 && $busIndex >= $destinationIndex) {
                                $arrivedDestination = true;
                                $busPos   = [
                                    'lat' => $polyline[$destinationIndex]['lat'],
                                    'lon' => $polyline[$destinationIndex]['lon']
                                ];
                                $busIndex = $destinationIndex;
                                $progress = 0.0;
                                $etaSourceDst = 0;
                                $etaTotal = $etaToSource;
                            }
                        }
                    }

                    $distanceToSource = $service->calculateRemainingDistanceWithProgress(
                        $polyline,
                        $busIndex,
                        $progress,
                        $fromIndex
                    );

                    if ($etaTotal <= 0 && $busIndex >= $destinationIndex) {
                        $arrivedDestination = true;
                        $busPos   = [
                            'lat' => $polyline[$destinationIndex]['lat'],
                            'lon' => $polyline[$destinationIndex]['lon']
                        ];
                        $busIndex = $destinationIndex;
                        $progress = 0.0;
                        $etaSourceDst = 0;
                        $etaTotal = 0;
                    }

                    $alerts            = [];
                    $destinationAlerts = [];

                    // =========================================================
                    // تعديل شرط اكتشاف المحطة: تجاهل محطة الوجهة (toStation)
                    // =========================================================
                    if (!$isStopped && $busIndex >= $fromIndex) {
                        $currentStation = $this->findCurrentStationOnRoute(
                            $stationsCache,
                            $busIndex,
                            $busPos
                        );

                        if ($currentStation
                            && isset($stopScheduleFull[$currentStation->id])
                            && $lastStationId != $currentStation->id
                            && !$arrivedDestination
                            && $currentStation->id != $toStation->id   // ✅ تجاهل محطة الوجهة
                        ) {
                            $isStopped         = true;
                            $currentStopStation= $currentStation->id;
                            $stopDuration      = (float) ($stopScheduleFull[$currentStation->id]['stop_duration'] ?? 10);
                            $stopRemaining     = $stopDuration;
                            $busPos            = [
                                'lat' => $currentStation->Latitude,
                                'lon' => $currentStation->Longitude
                            ];
                            $busIndex          = $currentStation->polyline_index;
                            $progress          = 0.0;
                            $etaToSource       = 0;

                            $stationName = $this->cleanStationName($currentStation->StationName);
                            $arrivedKey  = "alert:{$busId}:{$currentStation->id}:arrived";
                            if (!Redis::exists($arrivedKey)) {
                                Redis::setex($arrivedKey, 300, 1);
                                $alerts[] = [
                                    'type'    => 'arrived',
                                    'message' => "وصل الباص إلى محطة {$stationName} وسيقف لفترة قصيرة"
                                ];
                            }
                        }
                    }

                    // =========================================================
                    // تنبيهات المصدر (لا تتغير)
                    // =========================================================
                    $FromStation           = $this->cleanStationName($fromStation->StationName);
                    $sourceApproachingKey  = "alert:{$busId}:{$fromStation->id}:approaching";
                    $sourceArrivingKey     = "alert:{$busId}:{$fromStation->id}:arriving";
                    $sourceArrivedKey      = "alert:{$busId}:{$fromStation->id}:arrived";

// زيادة فترة قفل Redis لمنع توليد الإشعار مرة أخرى من الباك إند لنفس الرحلة (مثلاً 600 ثانية = 10 دقائق)
if (!$isStopped && $etaToSource <= 60 && $etaToSource > 15 && !Redis::exists($sourceApproachingKey)) {
    Redis::setex($sourceApproachingKey, 600, 1);
    $alerts[] = [
        'type'    => 'approaching',
        'message' => "الباص يقترب من محطة {$FromStation} (متوقع خلال دقيقة)"
    ];
}

if (!$isStopped && $etaToSource <= 0 && !Redis::exists($sourceArrivedKey)) {
    Redis::setex($sourceArrivedKey, 600, 1);
    $alerts[] = [
        'type'    => 'arrived',
        'message' => "وصل الباص الآن إلى محطة الصعود {$FromStation}"
    ];
}
/*                     if (!$isStopped && $etaToSource <= 60 && $etaToSource > 15 && !Redis::exists($sourceArrivedKey)) {
                        Redis::setex($sourceArrivedKey, 180, 1);
                        $alerts[] = [
                            'type'    => 'arrived',
                            'message' => "وصل الباص إلى محطة {$FromStation}"
                        ];
                    }
                    if (!$isStopped && $etaToSource <= 10 && $etaToSource > 5 && !Redis::exists($sourceApproachingKey)) {
                        Redis::setex($sourceApproachingKey, 180, 1);
                        $alerts[] = [
                            'type'    => 'arriving_soon',
                            'message' => "الباص يقترب من محطة {$FromStation} (متوقع خلال دقيقة)"
                        ];
                    }
                    if (!$isStopped && $etaToSource <= 5 && $etaToSource > 0 && !Redis::exists($sourceArrivingKey)) {
                        Redis::setex($sourceArrivingKey, 180, 1);
                        $alerts[] = [
                            'type'    => 'arriving_now',
                            'message' => "الباص على وشك الوصول إلى محطة {$FromStation}"
                        ];
                    } */

                    // =========================================================
                    // تنبيهات الوجهة: تعتمد على $passedSource و $etaSourceDst فقط
                    // =========================================================
                    $ToStation               = $this->cleanStationName($toStation->StationName);
                    $destinationApproachingKey = "alert:{$busId}:{$toStation->id}:approaching";
                    $destinationArrivingKey    = "alert:{$busId}:{$toStation->id}:arriving";
                    $destinationArrivedKey     = "alert:{$busId}:{$toStation->id}:arrived";


                    // 3. تنبيهات محطة النزول (الوجهة)
                    // =========================================================
                    if ($passedSource) {
                        // تنبيه الاستعداد للنزول (بين 60 و 15 ثانية)
                        if ($etaSourceDst <= 60 && $etaSourceDst > 15 && !Redis::exists($destinationApproachingKey)) {
                            Redis::setex($destinationApproachingKey, 180, 1);
                            $destinationAlerts[] = [
                                'type'    => 'destination_approaching',
                                'message' => "استعد للنزول، الباص يقترب من محطة {$ToStation}"
                            ];
                        }

                        // تنبيه الوصول للوجهة
                        if ($etaSourceDst <= 0 && !Redis::exists($destinationArrivedKey)) {
                            Redis::setex($destinationArrivedKey, 300, 1);
                            $destinationAlerts[] = [
                                'type'    => 'destination_arrived',
                                'message' => "وصل الباص إلى محطة النزول {$ToStation}، رافقتكم السلامة!"
                            ];
                        }
                    }
/*                     if ($passedSource) {
                        if ($etaSourceDst <= 10 && $etaSourceDst > 5 && !Redis::exists($destinationApproachingKey)) {
                            Redis::setex($destinationApproachingKey, 180, 1);
                            $destinationAlerts[] = [
                                'type'    => 'destination_arriving_soon',
                                'message' => "الباص سيصل قريباً إلى محطة {$ToStation}"
                            ];
                        }
                        if ($etaSourceDst <= 5 && $etaSourceDst > 0 && !Redis::exists($destinationArrivingKey)) {
                            Redis::setex($destinationArrivingKey, 180, 1);
                            $destinationAlerts[] = [
                                'type'    => 'destination_arriving_now',
                                'message' => "الباص على وشك الوصول إلى محطة {$ToStation}"
                            ];
                        }
                        if ($etaSourceDst <= 0 && !Redis::exists($destinationArrivedKey)) {
                            Redis::setex($destinationArrivedKey, 300, 1);
                            $destinationAlerts[] = [
                                'type'    => 'destination_arrived',
                                'message' => "وصل الباص إلى محطة {$ToStation} وسيقف لفترة قصيرة"
                            ];
                        }
                    } */

                    $speedKmh = $isStopped ? 0 : round($effectiveSpeedMps * 3.6, 1);

                    $currentLastSegment = max($busIndex, $lastSegment);

                    $grouped[$key]['buses'][] = [
                        'bus_id'                     => $busId,
                        'position'                   => $busPos,
                        'distance_to_source_m'       => round($distanceToSource),
                        'alerts'                     => array_merge($alerts, $destinationAlerts),
                        'eta'                        => [
                            'bus_to_source'        => $service->formatDurationToMinSec($etaToSource),
                            'source_to_destination'=> $service->formatDurationToMinSec($etaSourceDst),
                            'bus_to_destination'   => $service->formatDurationToMinSec($etaTotal),
                        ],
                        'speed_kmh'                  => $speedKmh,
                        'bus_to_source_seconds'      => (int) round($etaToSource),
                        'source_to_destination_seconds'=> (int) round($etaSourceDst),
                        'bus_to_destination_seconds' => (int) round($etaTotal),
                        'segment_index'              => $busIndex,
                        'progress'                   => $progress,
                        'effective_speed_mps'        => $effectiveSpeedMps,
                        'source_effective_speed_mps' => $sourceEffectiveSpeedMps,
                        'is_stopped'                 => $isStopped,
                        'stop_station_id'            => $currentStopStation,
                        'stop_remaining'             => $stopRemaining,
                        'last_station_id'            => $lastStationId,
                        'stop_schedule'              => $stopSchedule,
                        'trip_start_time'            => $tripStartTime,
                        'passed_source'              => $passedSource,
                        'arrived_destination'        => $arrivedDestination,
                        'last_segment'               => $currentLastSegment,
                    ];
                }

                $grouped[$key]['_stop_schedule_full']      = $stopScheduleFull;
                $grouped[$key]['_trip_start_time']         = $tripStartTime;
                $grouped[$key]['_total_eta']               = $totalEta;
                $grouped[$key]['_source_effective_speed_mps'] = $sourceEffectiveSpeedMps;
            }

            else {

                $speeds = $service->getBusesSpeeds($buses->pluck('id')->toArray());

                $positions = $service->generateBusesOnPolylineBeforeFrom(
                    $polylineBefore,
                    $buses,
                    $speeds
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
                        $avgTimes,
                        $busIndex
                    );

                    $source_to_destination   = $totalEta;
                    $etaToDestinationTotal   = $etaToSource + $source_to_destination;

                    $speedMps                = ($speed * 1000) / 3600;
                    $effectiveSpeedMps       = ($etaToSource > 0)
                        ? ($distanceToSource / $etaToSource)
                        : $speedMps;

                    $filteredStopSchedule = $this->filterStopScheduleFromBusPosition(
                        $stopScheduleFull,
                        $stationsCache,
                        $busIndex,
                        $progress,
                        $destinationIndex
                    );

                    $grouped[$key]['buses'][] = [
                        'bus_id'   => $bus->id,
                        'position' => [
                            'lat' => $busPos['lat'],
                            'lon' => $busPos['lon'],
                        ],
                        'distance_to_source_m' => round($distanceToSource),
                        'eta' => [
                            'bus_to_source'        => $service->formatDurationToMinSec($etaToSource),
                            'source_to_destination'=> $service->formatDurationToMinSec($source_to_destination),
                            'bus_to_destination'   => $service->formatDurationToMinSec($etaToDestinationTotal),
                        ],
                        'speed_kmh'                  => round($speed, 1),
                        'bus_to_source_seconds'      => (int) round($etaToSource),
                        'source_to_destination_seconds'=> (int) round($source_to_destination),
                        'bus_to_destination_seconds' => (int) round($etaToDestinationTotal),
                        'segment_index'              => $busIndex,
                        'progress'                   => $progress,
                        'effective_speed_mps'        => $effectiveSpeedMps,
                        'source_effective_speed_mps' => $sourceEffectiveSpeedMps,
                        'is_stopped'                 => false,
                        'stop_station_id'            => null,
                        'stop_remaining'             => 0,
                        'last_station_id'            => null,
                        'stop_schedule'              => $filteredStopSchedule,
                        'trip_start_time'            => $tripStartTime,
                        'passed_source'              => false,
                        'arrived_destination'        => false,
                        'last_segment'               => $busIndex,
                    ];
                }

                $grouped[$key]['_stop_schedule_full']      = $stopScheduleFull;
                $grouped[$key]['_trip_start_time']         = $tripStartTime;
                $grouped[$key]['_total_eta']               = $totalEta;
                $grouped[$key]['_source_effective_speed_mps'] = $sourceEffectiveSpeedMps;
            }

            $maxEtaSeconds = 0;
            foreach ($grouped[$key]['buses'] as $busData) {
                $maxEtaSeconds = max($maxEtaSeconds, $busData['bus_to_destination_seconds']);
            }

            Redis::setex(
                $redisKey,
                max(300, $maxEtaSeconds + 60),
                json_encode([
                    'saved_time'               => $request->time,
                    'route_id'                 => $match->route_id,
                    'direction'                => $match->direction,
                    'from_station_id'          => $fromStation->id,
                    'to_station_id'            => $toStation->id,
                    'buses'                    => $grouped[$key]['buses'],
                    'stop_schedule'            => $grouped[$key]['_stop_schedule_full'],
                    'trip_start_time'          => $grouped[$key]['_trip_start_time'],
                    'total_eta'                => $grouped[$key]['_total_eta'],
                    'source_effective_speed_mps'=> $grouped[$key]['_source_effective_speed_mps'],
                    'max_eta_seconds'          => $maxEtaSeconds,
                ])
            );
        }
        return response()->json(array_values($grouped));

     /*   return response()->json([
          'from'    => $fromStation->StationName,
            'to'      => $toStation->StationName,
            'time'    => $request->time,
            'routes'  => array_values($grouped),
        ]);*/
    }

    private function calculateProgressFromSourceToDestinationHistorical(
        array $polyline,
        int $fromIndex,
        int $destinationIndex,
        float $elapsedTime,
        array $avgTimes,
        \Illuminate\Support\Collection $stationsCache,
        array $stopScheduleFull,
        int $fromStationId,
        int $toStationId,
        $match
    ): float {
        if ($elapsedTime <= 0) {
            return 0;
        }

        $totalDistance = 0;
        for ($i = $fromIndex; $i < $destinationIndex; $i++) {
            $totalDistance += $this->haversine(
                $polyline[$i]['lat'], $polyline[$i]['lon'],
                $polyline[$i+1]['lat'], $polyline[$i+1]['lon']
            );
        }

        $totalExpectedTime = 0;
        $fromOrder = null;
        $toOrder = null;

        foreach ($stationsCache as $station) {
            if ($station->id == $fromStationId) {
                $fromOrder = $station->station_order;
            }
            if ($station->id == $toStationId) {
                $toOrder = $station->station_order;
            }
        }

        if ($fromOrder !== null && $toOrder !== null && $fromOrder < $toOrder) {
            for ($order = $fromOrder; $order < $toOrder; $order++) {
                $key = $match->route_id . '_' . $match->direction . '_' . $order . '_' . ($order + 1);
                $totalExpectedTime += $avgTimes[$key] ?? 60;
                $nextStation = $stationsCache->firstWhere('station_order', $order + 1);
                if ($nextStation && isset($stopScheduleFull[$nextStation->id])) {
                    $totalExpectedTime += $stopScheduleFull[$nextStation->id]['stop_duration'] ?? 0;
                }
            }
        } else {
            $totalExpectedTime = $totalDistance / 8.33;
        }

        if ($totalExpectedTime <= 0) {
            return 0;
        }

        $progressRatio = min(1, $elapsedTime / $totalExpectedTime);
        return $progressRatio * $totalDistance;
    }

    private function haversine($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earthRadius * $c;
    }

    private function findCurrentStationOnRoute(
        $stations,
        int $busIndex,
        array $busPos
    ) {
        $nearest = null;
        $nearestDiff = PHP_INT_MAX;

        foreach ($stations as $station) {
            $diff = abs($station->polyline_index - $busIndex);
            if ($diff > 2) {
                continue;
            }

            $dist = $this->haversine(
                $busPos['lat'],
                $busPos['lon'],
                $station->Latitude,
                $station->Longitude
            );

            if ($dist > 20) {
                continue;
            }

            if ($diff < $nearestDiff) {
                $nearest = $station;
                $nearestDiff = $diff;
            }
        }

        return $nearest;
    }

    private function filterStopScheduleFromBusPosition(
        array $stopSchedule,
        \Illuminate\Support\Collection $stationsCache,
        int $busSegmentIndex,
        float $busProgress,
        int $destinationIndex
    ): array {
        $nextStation = null;
        foreach ($stationsCache as $st) {
            if ($st->polyline_index >= $busSegmentIndex) {
                if ($st->polyline_index == $busSegmentIndex && $busProgress > 0) {
                    continue;
                }
                $nextStation = $st;
                break;
            }
        }
        if (!$nextStation) {
            $nextStation = $stationsCache->last();
        }

        $fromOrder = $nextStation->station_order;

        $toOrder = null;
        foreach ($stationsCache as $st) {
            if ($st->polyline_index == $destinationIndex) {
                $toOrder = $st->station_order;
                break;
            }
        }
        if ($toOrder === null) {
            $toOrder = $stationsCache->last()->station_order;
        }

        if ($fromOrder > $toOrder) {
            return [];
        }

        return array_filter($stopSchedule, function($data, $stationId) use ($stationsCache, $fromOrder, $toOrder) {
            $station = $stationsCache->firstWhere('id', $stationId);
            if (!$station) return false;
            return $station->station_order >= $fromOrder && $station->station_order <= $toOrder;
        }, ARRAY_FILTER_USE_BOTH);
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

    
    public function predictTraffic(Request $request, TrafficPredictionService $service) 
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
 
        // نفس منطق جلب route_id و direction من simulateRoute 
        $match = BusStationLog::from('bus_station_logs as from_log') 
            ->join('bus_station_logs as to_log', function ($join) { 
                $join->on('from_log.route_id', '=', 'to_log.route_id') 
                    ->on('from_log.direction', '=', 'to_log.direction') 
                    ->on('from_log.trip_id', '=', 'to_log.trip_id'); 
            }) 
            ->where('from_log.station_id', $fromStation->id) 
            ->where('to_log.station_id', $toStation->id) 
            ->whereColumn('to_log.station_order', '>', 'from_log.station_order') 
            ->select( 
                'from_log.route_id', 
                'from_log.direction' 
            ) 
            ->groupBy('from_log.route_id', 'from_log.direction') 
            ->first(); 
 
        if (!$match) { 
            return response()->json(['message' => 'لا يوجد مسار بين المحطتين'], 404); 
        } 

 
        $result = $service->predictForRoute( 
            $match->route_id, 
            $match->direction, 
            $fromStation->id, 
            $toStation->id, 
            $request->time 
        ); 
        $routeName = Route::where('id',$match->route_id)->pluck('RouteName')  ;
 
        return response()->json(['RouteName'=>$routeName,'result'=>$result]); 
    } 
}
