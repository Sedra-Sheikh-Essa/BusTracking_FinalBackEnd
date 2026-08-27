<?php

namespace App\Services;

use App\Models\Traffic_data;
use App\Models\Street;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class TrafficPredictionService
{
    /**
     * التنبؤ بالازدحام لمسار معيّن بين محطتين
     */
    public function predictForRoute($routeId, $direction, $fromStationId, $toStationId, $time)
    {
        // 1) جلب الشوارع وملفات CSV من traffic_datas
        $trafficRows = Traffic_data::where('route_id', $routeId)
            ->where('direction', $direction)
            ->orderBy('streetOrderOnRoute')
            ->get();

        if ($trafficRows->isEmpty()) {
            return [
                'route_id' => $routeId,
                'direction' => $direction,
                'streets' => [],
                'message' => 'لا توجد بيانات ازدحام لهذا المسار حالياً',
            ];
        }

        // تجهيز قائمة الملفات والشوارع
        $files = [];
        $streetsMeta = [];

        foreach ($trafficRows as $row) {

            $street = Street::find($row->street_id);
            if (!$street) continue;

            // مسار CSV الصحيح
            $fullPath = storage_path("app/imports/Traffic/TrafficData/{$row->file_path}.csv");

            if (!file_exists($fullPath)) continue;

            $files[] = $fullPath;

            $streetsMeta[] = [
                'street_id'   => $street->id,
                'street_name' => $street->streetName,
                'file_path'   => $fullPath,
            ];
        }

        if (empty($files)) {
            return [
                'route_id' => $routeId,
                'direction' => $direction,
                'streets' => [],
                'message' => 'لا توجد ملفات CSV صالحة لهذا المسار',
            ];
        }

        // 2) استدعاء سكربت Python
        $pythonResult = $this->callPython($time, $files, $streetsMeta);

        // 3) تحويل النتائج إلى رسائل ازدحام
        $streetsWithMessages = $this->buildCongestionMessages($streetsMeta, $pythonResult);

        return [
            'route_id' => $routeId,
            'direction' => $direction,
            'streets' => $streetsWithMessages,
        ];
    }

protected function callPython(string $time, array $files, array $streetsMeta): array
    {
        // 1. مسار Python ومسار predict.py
        $python = '"C:\\Users\\xxx\\AppData\\Local\\Programs\\Python\\Python310\\python.exe"';
        $script = '"' . base_path('storage/app/imports/python/predict.py') . '"';

        // 2. تجميع البارامترات
        $args = [
            '--time=' . escapeshellarg($time),
            '--streets=' . escapeshellarg(implode(',', array_column($streetsMeta, 'street_id'))),
        ];

        foreach ($files as $file) {
            $args[] = '--file=' . escapeshellarg($file);
        }

        // 3. بناء الأمر المباشر للنظام (إضافة SystemRoot يدوياً قبل الأمر)
        $fullCmd = "set SystemRoot=C:\\Windows&& " . $python . " " . $script . " " . implode(' ', $args) . " 2>&1";

        // 4. التنفيذ المباشر الموثوق عبر shell_exec
        $output = shell_exec($fullCmd);

        if (!$output) {
            return [];
        }

        $output = trim($output);

        // 5. قراءة الـ JSON الناتج
        $decoded = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // في حال وجود أي رسائل إضافية، البحث عن آخر سطر يمثل JSON صحيح
        $lines = explode("\n", str_replace("\r", "", $output));
        foreach (array_reverse($lines) as $line) {
            $data = json_decode(trim($line), true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                return $data;
            }
        }

        return [];
    }

    protected function buildCongestionMessages(array $streetsMeta, array $pythonResult): array
    {
        $resultByStreetId = [];

        if (!empty($pythonResult['streets'])) {
            foreach ($pythonResult['streets'] as $row) {
                $resultByStreetId[$row['street_id']] = $row;
            }
        }

        $output = [];

        foreach ($streetsMeta as $meta) {

            $streetId = $meta['street_id'];
            $name     = $meta['street_name'];

            $pred = $resultByStreetId[$streetId] ?? null;

            if (!$pred || !isset($pred['vehicleCount']) || !isset($pred['avgSpeed']) ) {
                $output[] = [
                    'street_id'   => $streetId,
                    'street_name' => $name,
                    'level'       => 'unknown',
                    'message'     => "لا توجد بيانات كافية عن الازدحام في شارع {$name}",
                ];
                continue;
            }

            $vehicleCount = floatval($pred['vehicleCount']) ?? 0.0;
            $avgSpeed     = floatval($pred['avgSpeed']) ?? 0.0;

            [$level, $msg] = $this->congestionLevelMessage($name, $vehicleCount, $avgSpeed);

            $output[] = [
                'street_id'      => $streetId,
                'street_name'    => $name,
                'vehicleCount'   => $vehicleCount,
                'avgSpeed'       => $avgSpeed,
                'level'          => $level,
                'message'        => $msg,
            ];
        }

        return $output;
    }

    protected function congestionLevelMessage(string $streetName, int $vehicleCount, float $avgSpeed): array
    {
        if ($vehicleCount > 14 && $avgSpeed < 40) {
            return ['very_high', "🚦 ازدحام مرتفع جداً على {$streetName}\nعدد المركبات المتوقع: {$vehicleCount}\nالسرعة المتوقعة: {$avgSpeed} كم/س"];
        }

        if ($vehicleCount > 10 && $avgSpeed < 50) {
            return ['high', "🚦 ازدحام مرتفع على {$streetName}\nعدد المركبات المتوقع: {$vehicleCount}\nالسرعة المتوقعة: {$avgSpeed} كم/س"];
        }

        if ($vehicleCount >= 6 && $avgSpeed < 70) {
            return ['medium', "🚦 ازدحام متوسط على {$streetName}\nعدد المركبات المتوقع: {$vehicleCount}\nالسرعة المتوقعة: {$avgSpeed} كم/س"];
        }

        return ['low', "✅ حركة المرور خفيفة على {$streetName}\nعدد المركبات المتوقع: {$vehicleCount}\nالسرعة المتوقعة: {$avgSpeed} كم/س"];
    }
}
