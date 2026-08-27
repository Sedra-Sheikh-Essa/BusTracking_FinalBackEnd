<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\RouteStation;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;

class ImportRouteStation extends Command
{
    protected $signature = 'RouteStation:import {file}';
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
            // تجهيز البيانات
            $data = [
               
                'station_id' => $row['station_id'],
                'route_id' => $row['route_id'],
                'stopOrder' => $row['station_order'],
            ];

            // التحقق
            $validator = Validator::make($data, [
                'station_id' => 'required|integer|exists:stations,id',
                'route_id' => 'required|integer|exists:routes,id',
                'stopOrder' => 'required|integer|min:1',
                
            ]);

            if ($validator->fails()) {
                $failedCount++;
                Log::error("VALIDATION ERRORS", [
                    'row' => $row,
                    'errors' => $validator->errors()->all()
                ]);
                continue;
            }

            RouteStation::create($data);
            $successCount++;
        }

        $this->info("Import Completed");
        $this->info("Successful rows: $successCount");
        $this->info("Failed rows: $failedCount");

        return Command::SUCCESS;
    }

   
}