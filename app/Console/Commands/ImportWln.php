<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BusTracking;
use App\Models\Bus;
use App\Services\GeoService;
use Carbon\Carbon;

class ImportWln extends Command
{
    protected $signature = 'wln:import {file}';
    protected $description = 'Import WLN file to MySQL';

    public function handle()
    {
        $fileName = $this->argument('file');
        $filePath = storage_path('app/imports/' . $fileName);

        if (!file_exists($filePath)) {
            $this->error("File not found: $filePath");
            return;
        }

        $bus = Bus::where('busNumber', 368)->first();
        if (!$bus) {
            $this->error("Bus not found");
            return;
        }

        $busId  = $bus->id;
        $driver = $bus->driver->DriverName ?? null;

        $file = file($filePath);

        foreach ($file as $line) {

            $p = explode(';', trim($line));
            if (count($p) < 8) continue;

            $time = Carbon::createFromTimestamp((int)$p[1]);

            $lat = (float)$p[3];
            $lng = (float)$p[2];

            $speed  = (int)$p[4];
            $course = (int)$p[5];

            preg_match('/ALT:([\d\.]+)/', $p[6], $alt);
            preg_match('/pwr_ext:([\d\.]+)/', $p[6], $ext);
            preg_match('/pwr_int:([\d\.]+)/', $p[6], $int);
            preg_match('/SATS:(\d+)/', $p[7], $sats);

            // ✅ Odometer من الملف (io_66)
            preg_match('/io_66:(\d+)/', $p[7], $odo);
            $odometer = isset($odo[1]) ? ((int)$odo[1] / 1000) : null;

            // Location مع fallback
            $location = GeoService::getLocation($lat, $lng);
            if (empty($location)) {
                $location = "Lat: {$lat}, Lng: {$lng}";
            }

            BusTracking::create([
                'Time'        => $time,
                'Latitude'    => $lat,
                'Longitude'   => $lng,
                'Speed'       => $speed,
                'Course'      => $course,
                'Altitude'    => $alt[1] ?? null,
                'Location'    => $location,
                'Ignition'    => $speed > 0,
                'Ext_Battery' => $ext[1] ?? null,
                'Int_Battery' => $int[1] ?? null,
                'Sats'        => $sats[1] ?? null,
                'Odometer'    => $odometer,
                'bus_id'      => $busId,
                'Driver'      => $driver,
            ]);
        }

        $this->info("WLN file imported successfully");
    }
}
