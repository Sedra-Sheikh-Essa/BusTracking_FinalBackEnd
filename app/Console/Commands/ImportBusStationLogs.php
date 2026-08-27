<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use App\Models\BusStationLog ;

class ImportBusStationLogs extends Command
{
    protected $signature = 'busstationlogs:import {file}';
    protected $description = 'Import Bus Station Logs XLSX';

    public function handle()
    {
        $rows = Excel::toCollection(
            new class implements ToCollection, WithHeadingRow {
                public function collection(Collection $rows)
                {
                    return $rows;
                }
            },
            $this->argument('file')
        )[0];

        $successCount = 0;
        $failedCount = 0;

        foreach ($rows as $row) {

            // تجاهل الصفوف الفارغة
            if ($row->filter()->isEmpty()) {
                continue;
            }

            // تحويل وقت Excel إلى timestamp صالح
            $arrival = $this->excelTimeToTimestamp($row['arrival_time']);
            $departure = $this->excelTimeToTimestamp($row['departure_time']);

            // تحويل stop_duration إلى timestamp صالح
            $stopDuration = $this->excelDurationToTimestamp($row['stop_duration']);

            // تحويل travel_time_from_prev إلى timestamp صالح أو null
            $travelTime = $row['travel_time_from_prev'] ? $this->excelDurationToTimestamp($row['travel_time_from_prev']) : null;

            // تجهيز البيانات
            $data = [
                'bus_id' => $row['bus_id'],
                'station_id' => $row['station_id'],
                'route_id' => $row['route_id'],
                'arrival_time' => $arrival,
                'departure_time' => $departure,
                'stop_duration' => $stopDuration,
                'travel_time_from_prev' => $travelTime,
                'station_order'=>$row['station_order'],
                'direction' => trim($row['direction']),
            ];

            // التحقق
            $validator = Validator::make($data, [
                'bus_id' => 'required|integer|exists:buses,id',
                'station_id' => 'required|integer|exists:stations,id',
                'route_id' => 'required|integer|exists:routes,id',
                'arrival_time' => 'required|date_format:Y-m-d H:i:s',
                'departure_time' => 'required|date_format:Y-m-d H:i:s',
                'stop_duration' => 'required|date_format:Y-m-d H:i:s',
                'travel_time_from_prev' => 'nullable|date_format:Y-m-d H:i:s',
                'station_order'=> 'required|integer|min:1',
                'direction'=> 'required|in:ذهاب,إياب',
            ]);

            if ($validator->fails()) {
                $failedCount++;
                Log::error("VALIDATION ERRORS", [
                    'row' => $row,
                    'errors' => $validator->errors()->all()
                ]);
                continue;
            }

            BusStationLog::create($data);
            $successCount++;
        }

        $this->info("Import Completed");
        $this->info("Successful rows: $successCount");
        $this->info("Failed rows: $failedCount");

        return Command::SUCCESS;
    }

    
     /* تحويل وقت Excel إلى صيغة timestamp صالحة
     */
    private function excelTimeToTimestamp($excelTime)
    {
        if (!is_numeric($excelTime)) {
            return null;
        }
        $seconds = round($excelTime * 86400);
        $time = gmdate('H:i:s', $seconds);
        return "2024-01-01 $time";
    }

    
    /* تحويل مدة (stop_duration أو travel_time) من Excel إلى timestamp صالح
     */
    private function excelDurationToTimestamp($excelDuration)
    {
        if (!is_numeric($excelDuration)) {
            return null;
        }
        $seconds = round($excelDuration * 86400);
        $time = gmdate('H:i:s', $seconds);
        return "2024-01-01 $time";
    }
}