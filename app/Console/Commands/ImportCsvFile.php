<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Bus;
use App\Models\BusTracking;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;

class ImportCsvFile extends Command
{
    protected $signature = 'gps:import {file} {--bus=368}';
    protected $description = 'Import GPS XLSX';

    public function handle()
    {
        $bus = Bus::where('busNumber', $this->option('bus'))
            ->with('driver')
            ->first();

        if (!$bus || !$bus->driver) {
            $this->error('Bus or Driver not found');
            return Command::FAILURE;
        }

        // قراءة الملف كـ Collection
        $rows = Excel::toCollection(new class implements ToCollection, WithHeadingRow {
            public function collection(Collection $rows)
            {
                return $rows;
            }
        }, $this->argument('file'))[0];

        foreach ($rows as $row) {
           // dd($row->keys());

            // 1) تحويل الوقت
            $time = $row['time_in_syria'];

            // إذا كان تاريخ نصي
            if (!is_numeric($time)) {
                if (strpos($time, ':') === false) {
                    $time = Carbon::createFromFormat('d/m/Y H:i', $time)->format('Y-m-d H:i:s');
                } else {
                    // إذا فيه ثواني
                    $time = Carbon::createFromFormat('d/m/Y H:i:s', $time)->format('Y-m-d H:i:s');
                }
            } else {
                // إذا كان Unix timestamp
                $time = Carbon::createFromTimestamp($time)->format('Y-m-d H:i:s');
            }

            // 2) تنظيف Odo
            $odo = $row['odo'] ?? null;
            if ($odo) {
                $odo = str_replace('km', '', $odo);
                $odo = str_replace(' ', '', $odo);
                $odo = floatval($odo);
            }

            BusTracking::create([
                'bus_id' => $bus->id,
                'Driver' => $bus->driver->DriverName,
                'Time' => $time,
                'Longitude' => $row['longitude'],
                'Latitude' => $row['latitude'],
                'Speed' => $row['speed'],
                'Heading' => $row['heading'],
                'Altitude' => $row['altitude'],
                'Ext_Battery' => $row['ext_battery'],
                'Int_Battery' => $row['int_battery'],
                'Sats' => $row['sats'],
                'Ignition' => $row['ignition'],
                'Fuel_level' => $row['fuel'],
                'Gsm' =>$row['gsm'],
                'Odo' => $odo,
                'Location' => null
            ]);
        }

        $this->info('XLSX Imported Successfully');
        return Command::SUCCESS;
    }
}

