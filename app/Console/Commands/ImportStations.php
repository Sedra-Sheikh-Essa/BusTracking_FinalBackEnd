<?php

namespace App\Console\Commands;
use Illuminate\Support\Facades\Log;
use Illuminate\Console\Command;
use App\Models\Station; 
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;

class ImportStations extends Command
{
    protected $signature = 'stations:import {file}';
    protected $description = 'Import Stations XLSX';

    public function handle()
    {
        // قراءة الملف كـ Collection
        $rows = Excel::toCollection(new class implements ToCollection, WithHeadingRow {
            public function collection(Collection $rows)
            {
                

                return $rows;
            }
        }, $this->argument('file'))[0];

     foreach ($rows as $row) {

    if (!empty($row['stationname'])) {

        Station::updateOrCreate(
            ['StationName' => $row['stationname']],
            [
                'Latitude' => $row['latitude'] ?? null,
                'Longitude' => $row['longitude'] ?? null,
            ]
        );

    } else {
        Log::warning("StationName is empty in row: " . json_encode($row));
    }

}

$this->info('Stations Imported Successfully');
return Command::SUCCESS;
} 
 }