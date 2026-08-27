<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Log;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\Traffic_data ;
use App\Models\Street ;
use App\Models\Route ;

class ImportTrafficData extends Command
{
    protected $signature = 'traffic:import {file}';
    protected $description = 'Import Traffic Data from XLSX file';

    public function handle()
    {
        $fileName = $this->argument('file');
        $filePath = null;
        
        // قائمة بالأماكن المحتملة للبحث عن الملف
        $possiblePaths = [
            $fileName, // المسار المباشر
            storage_path('app/imports/traffic/' . $fileName),
            storage_path('app/' . $fileName),
            storage_path('imports/traffic/' . $fileName),
            base_path($fileName),
            getcwd() . DIRECTORY_SEPARATOR . $fileName, // المجلد الحالي
            public_path($fileName),
        ];
        
        // البحث عن الملف في جميع الأماكن الممكنة
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $filePath = $path;
                break;
            }
        }
        
        // إذا لم يتم العثور على الملف
        if (!$filePath) {
            $this->error("File not found: {$fileName}");
            $this->info("Searched in:");
            foreach ($possiblePaths as $path) {
                $this->line("  - " . $path);
            }
            $this->info("\n💡 Tip: Make sure the file exists in storage/app/imports/traffic/");
            return Command::FAILURE;
        }
        
        $this->info("✅ Reading file: " . $filePath);
        
        // قراءة البيانات من الإكسل
        $rows = Excel::toCollection(new class implements ToCollection, WithHeadingRow {
            public function collection(Collection $rows)
            {
                return $rows;
            }
        }, $filePath)[0];
        
        $this->info("Total rows found: " . $rows->count());
        
        // عرض أسماء الأعمدة المتوفرة
        if ($rows->count() > 0) {
            $firstRow = (array) $rows[0];
            $this->info("Available columns: " . implode(', ', array_keys($firstRow)));
        }
        
        $importedCount = 0;
        $errorCount = 0;
        $skippedCount = 0;
        
        // بدء المعاملة
        DB::beginTransaction();
        
        try {
            foreach ($rows as $index => $row) {
                // تحويل الصف إلى مصفوفة للتعامل معه بسهولة
                $rowArray = (array) $row;
                
                // عرض أول صف كعينة
                if ($index === 0) {
                    $this->info("Sample row data: " . json_encode($rowArray, JSON_UNESCAPED_UNICODE));
                }
                
                // قراءة البيانات من الصف - دعم لأسماء متعددة للأعمدة
                $routeId =$row['routeid'] ;
                $streetId = $row['streetid'];
                $direction = $row['direction'];
                $streetOrderOnRoute =$row['streetorderonroute'];
                $filePathFromExcel =$row['filepath'] ;
                $from = $row['from'];
                $to = $row['to'];
                $streetName = $row['streetname'];
                
                // التحقق من البيانات المطلوبة
                if (empty($routeId) ) {
                    $this->warn("Missing route_id in row " . ($index + 1) );
                    $errorCount++;
                    continue;
                }
                
                // التحقق من وجود route_id في جدول routes
                $routeExists = Route::where('id', $routeId)->exists();
                if (!$routeExists) {
                    $this->warn("Route ID {$routeId} not found in routes table - skipping row " . ($index + 1));
                    $skippedCount++;
                    continue;
                }
                
             
                // التحقق من وجود street_id في جدول streets
                $streetExists = Street::where('id',$streetId)->exists();
                if (!$streetExists) {
                    $this->warn("Street ID {$streetId} not found in streets table - skipping row " . ($index + 1));
                    $skippedCount++;
                    continue;
                }
           
                
                // معالجة مسار الملف
                if (!empty($filePathFromExcel)) {
                    $finalFilePath = $filePathFromExcel;
                } else {
                    // إذا لم يوجد، استخدم اسم ملف الإكسل الأصلي بدون امتداد
                    $finalFilePath = pathinfo($fileName, PATHINFO_FILENAME);
                }
                
                // إدخال أو تحديث البيانات في جدول traffic_data
                $existing =Traffic_data::
                    where('route_id', $routeId)
                    ->where('street_id', $streetId)
                    ->where('direction', $direction)
                    ->first();
                
                if ($existing) {
                    // تحديث السجل الموجود
                    Traffic_data::where('id', $existing->id)
                        ->update([
                            'file_path' => $finalFilePath,
                            'streetOrderOnRoute' => $streetOrderOnRoute,
                            'updated_at' => now(),
                        ]);
                    $this->line("🔄 Updated: route_id={$routeId}, street_id={$streetId}, direction={$direction}");
                } else {
                    // إضافة سجل جديد
                    $data =[
                        'route_id' => $routeId,
                        'street_id' => $streetId,
                        'direction' => $direction,
                        'streetOrderOnRoute' => $streetOrderOnRoute,
                        'file_path' => $finalFilePath,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $this->line("✅ Inserted: route_id={$routeId}, street_id={$streetId}, direction={$direction}");
                }

                Traffic_data::create($data);
                $importedCount++;
                
            }
            
            // تنفيذ المعاملة
         DB::commit();
            
            $this->info("\n================================================");
            $this->info("✅ Traffic Data Imported Successfully!");
            $this->info("✅ Imported: {$importedCount} records");
            $this->info("⚠️  Errors: {$errorCount} records");
            $this->info("⏭️  Skipped (missing route/street): {$skippedCount} records");
            $this->info("================================================");
            
            if ($errorCount > 0) {
                $this->warn("\n⚠️  Warning: {$errorCount} records were skipped due to missing route_id or street_id");
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("\n❌ Transaction failed: " . $e->getMessage());
            $this->error("Line: " . $e->getLine());
            $this->error("File: " . $e->getFile());
            Log::error("Traffic data import failed: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
        
    
    }
    
    // Get value from row by trying multiple possible keys
     
    private function getValueFromRow($row, $possibleKeys, $default = null)
    {
        foreach ($possibleKeys as $key) {
            if (isset($row[$key]) && !empty($row[$key])) {
                return $row[$key];
            }
        }
        return $default;
    }
}
