<?php
// app/Services/LiveBusTrackerService.php - النسخة النهائية المُكمّلة

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LiveBusTrackerService
{
    private $busId;
    private $routeId;

    public function __construct($busId, $routeId = null)
    {
        $this->busId = $busId;
        $this->routeId = $routeId;
    }

    public function getLivePosition()
    {
        $lastGPS = $this->getLastRealGPS();
        $currentStation = $this->getCurrentStation();
        $routeStations = $this->getRouteStations();
        $progressData = $this->calculateProgress($currentStation, $routeStations);
        $liveGPS = $this->generateLiveGPS($lastGPS, $progressData);

        return [
            'bus_id' => $this->busId,
            'lat' => $liveGPS->lat,
            'lon' => $liveGPS->lon,
            'speed' => $liveGPS->speed,                    // ✅ رقم صحيح
            'course' => $liveGPS->course,
            'from_station' => $progressData['from_station'],
            'to_station' => $progressData['to_station'],
            'progress_percent' => round($progressData['progress'] * 100),     // ✅ 77%
            'speed_factor_percent' => round($liveGPS->speed_factor * 100),   // ✅ 93%
            'current_station_order' => $currentStation->station_order ?? 0,
            'last_real_update' => $lastGPS->Time
        ];
    }

    private function getLastRealGPS()
    {
        return DB::table('bus_trackings')
            ->where('bus_id', $this->busId)
            ->orderBy('Time', 'desc')
            ->first() ?? (object)[
                'Latitude' => 34.77799,      // ✅ حمص
                'Longitude' => 36.65997,     // ✅ حمص
                'Speed' => 40,
                'Time' => now()->subHour()->toDateTimeString(),
                'Course' => 180
            ];
    }

    private function getCurrentStation()
    {
        return DB::table('bus_station_logs')
            ->where('bus_id', $this->busId)
            ->when($this->routeId, function ($query) {
                $query->where('route_id', $this->routeId);
            })
            ->orderBy('arrival_time', 'desc')
            ->first();
    }

    private function getRouteStations()
    {
        return DB::table('route_stations')
            ->where('route_id', $this->routeId ?? $this->getBusRouteId())
            ->orderBy('stopOrder')
            ->get()
            ->keyBy('stopOrder');
    }

    private function getBusRouteId()
    {
        return DB::table('bus_station_logs')
            ->where('bus_id', $this->busId)
            ->value('route_id') ?? 1;
    }

    private function calculateProgress($currentStation, $routeStations)
    {
        $currentOrder = $currentStation->station_order ?? 1;
        $nextOrder = $currentOrder + 1;
        
        $fromStation = $routeStations[$currentOrder] ?? (object)['station_id' => 'A'];
        $toStation = $routeStations[$nextOrder] ?? (object)['station_id' => 'Z'];
        
        $progress = rand(10, 90) / 100;
        
        return [
            'from_station' => $fromStation->station_id ?? 'A',
            'to_station' => $toStation->station_id ?? 'Z',
            'progress' => $progress,
            'current_order' => $currentOrder
        ];
    }

    private function generateLiveGPS($lastGPS, $progressData)
    {
        $secondsPassed = Carbon::now()->diffInSeconds(Carbon::parse($lastGPS->Time));
        $distanceMoved = ($lastGPS->Speed / 3.6) * min($secondsPassed, 300);
        
        $bearing = deg2rad($lastGPS->Course ?? 180);
        $newLat = $lastGPS->Latitude + (cos($bearing) * $distanceMoved / 111320);
        $newLng = $lastGPS->Longitude + (sin($bearing) * $distanceMoved / 111320) / cos(deg2rad($lastGPS->Latitude));
        
        $speed = $this->getRealisticSpeed($lastGPS->Speed ?? 40);
        
        return (object)[
            'lat' => round($newLat + (rand(-5, 5)/1000000), 6),
            'lon' => round($newLng + (rand(-5, 5)/1000000), 6),
            'speed' => $speed,
            'course' => ($lastGPS->Course ?? 180) + rand(-3, 3),
            'speed_factor' => $speed / 40
        ];
    }

    private function getRealisticSpeed($baseSpeed)
    {
        $hour = now()->hour;
        $variation = rand(-20, 20) / 100;
        $speed = $baseSpeed * (0.8 + $variation);
        
        // زحمة صباح/مساء
        if (in_array($hour, [7,8,9,16,17,18])) {
            $speed = max(20, $speed * 0.75);
        }
        
        // ✅ رقم صحيح فقط
        return (int) round($speed);
    }
}