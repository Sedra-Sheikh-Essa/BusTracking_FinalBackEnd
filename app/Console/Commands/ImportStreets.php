<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Log;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ImportStreets extends Command
{
    protected $signature = 'streets:import {file}';
    protected $description = 'Import Streets XLSX';

    public function handle()
    {
        $filePath = $this->argument('file');
        
        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return Command::FAILURE;
        }
        
        // قراءة البيانات من الإكسل
        $rows = Excel::toCollection(new class implements ToCollection, WithHeadingRow {
            public function collection(Collection $rows)
            {
                return $rows;
            }
        }, $filePath)[0];
        
        $this->info("Total rows found: " . $rows->count());
        
        $importedCount = 0;
        $errorCount = 0;
        
        // بدء المعاملة
        DB::beginTransaction();
        
        try {
            foreach ($rows as $index => $row) {
                // عرض أول صف كعينة
                if ($index === 0) {
                    $this->info("Sample row: " . json_encode($row));
                }
                
                $streetName = $row['streetName'] ?? $row['streetname'] ?? null;
                $streetId = $row['streetId'] ?? $row['streetid'] ?? null;
                $from = $row['from'] ?? null;
                $to = $row['to'] ?? null;
                
                if (!empty($streetName) && !empty($streetId)) {
                    // استعلام مباشر بدون Model
                    $existing = DB::table('streets')->where('id', $streetId)->first();
                    
                    if ($existing) {
                        // تحديث السجل الموجود
                        DB::table('streets')
                            ->where('id', $streetId)
                            ->update([
                                'streetName' => $streetName,
                                'start_point' => $from,
                                'end_point' => $to,
                                'updated_at' => now(),
                            ]);
                        $this->line("Updated: ID {$streetId}");
                    } else {
                        // إضافة سجل جديد
                        DB::table('streets')->insert([
                            'id' => $streetId,
                            'streetName' => $streetName,
                            'start_point' => $from,
                            'end_point' => $to,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $this->line("Inserted: ID {$streetId}");
                    }
                    $importedCount++;
                } else {
                    $this->warn("Missing data in row: " . json_encode($row));
                    $errorCount++;
                }
            }
            
            // تنفيذ المعاملة
            DB::commit();
            
            $this->info("=====================================");
            $this->info("Streets Imported Successfully: {$importedCount} records");
            $this->info("Errors: {$errorCount} records");
            $this->info("=====================================");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Transaction failed: " . $e->getMessage());
            Log::error("Import transaction failed: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}