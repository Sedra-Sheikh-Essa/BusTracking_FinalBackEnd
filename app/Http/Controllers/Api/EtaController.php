<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusTracking;
use Illuminate\Support\Facades\DB;
use App\Models\RouteStation;
use App\Models\Bus;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;


class EtaController extends Controller
{
     public function getBusesBetweenStationsByUuid(Request $request)
    {
        $nowHour = now()->hour;

        // 1️⃣ جلب UUIDs من body الطلب
        $sourceUuid = $request->input('source_uuid');
        $destinationUuid = $request->input('destination_uuid');

        if (!$sourceUuid || !$destinationUuid) {
            return response()->json([
                'error' => 'Both source_uuid and destination_uuid are required.'
            ], 400);
        }

        // 2️⃣ تحويل UUID للمصدر والهدف إلى stopOrder وroute_id
        $source = DB::table('route_stations')->where('uuid', $sourceUuid)->first();
        $target = DB::table('route_stations')->where('uuid', $destinationUuid)->first();

        if (!$source || !$target || $source->stopOrder >= $target->stopOrder) {
            return response()->json([
                'error' => 'Invalid source or target station'
            ], 400);
        }

        $routeId = $source->route_id; // نفترض أن المصدر والهدف على نفس المسار
        $sourceOrder = $source->stopOrder;
        $targetOrder = $target->stopOrder;

        // 3️⃣ جلب آخر سجل للباص قبل محطة المصدر (أقرب باص)
        $lastLog = DB::table('bus_station_logs')
            ->where('route_id', $routeId)
            ->where('station_order', '<=', $sourceOrder)
            ->orderByDesc('arrival_time')
            ->first();

        // إذا لا يوجد سجل، نستخدم Simulation على كامل المسافة
        if (!$lastLog) {
            $segments = DB::table('route_stations')
                ->where('route_id', $routeId)
                ->whereBetween('stopOrder', [$sourceOrder, $targetOrder])
                ->orderBy('stopOrder')
                ->get();

            $defaultFactor = 1.2;
            $eta = 0;
            foreach ($segments as $seg) {
                $eta += $seg->time_to_next * $defaultFactor;
            }

            return response()->json([
                'type' => 'Simulation (Google only)',
                'eta_minutes' => round($eta / 60, 1)
            ]);
        }

        // 4️⃣ Prediction: استخدم AI Factor من سجلات bus_station_logs
        $logs = DB::table('bus_station_logs as logs')
            ->join('route_stations as rs', function ($join) {
                $join->on('logs.route_id', '=', 'rs.route_id')
                     ->on('logs.station_order', '=', 'rs.stopOrder');
            })
            ->where('logs.route_id', $routeId)
            ->whereBetween('logs.station_order', [$lastLog->station_order, $targetOrder])
            ->whereHour('logs.arrival_time', $nowHour)
            ->orderByDesc('logs.arrival_time')
            ->limit(20)
            ->get();

        $factors = [];
        foreach ($logs as $row) {
            if ($row->time_to_next > 0 && $row->travel_time_from_prev > 0) {
                $factors[] = $row->travel_time_from_prev / $row->time_to_next;
            }
        }

        $factor = count($factors) ? array_sum($factors)/count($factors) : 1.2;

        // 5️⃣ حساب ETA من موقع الباص الحالي إلى المحطة الهدف
        $segments = DB::table('route_stations')
            ->where('route_id', $routeId)
            ->whereBetween('stopOrder', [$lastLog->station_order, $targetOrder])
            ->orderBy('stopOrder')
            ->get();

        $eta = 0;
        foreach ($segments as $seg) {
            $eta += $seg->time_to_next * $factor;
        }

        return response()->json([
            'type' => 'Prediction (AI Factor)',
            'eta_minutes' => round($eta / 60, 1),
            'from_station' => $lastLog->station_order,
            'to_station' => $targetOrder
        ]);
    }
}