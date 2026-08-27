<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GpsRecord;
use Illuminate\Support\Facades\Http;

class ResolveGpsLocations extends Command
{
    protected $signature = 'gps:resolve-locations';
    protected $description = 'Resolve GPS locations';

    public function handle()
    {
        GpsRecord::whereNull('location')
            ->limit(50)
            ->each(function ($record) {

                $record->location = $this->getLocationFromCoords(
                    $record->latitude,
                    $record->longitude
                );

                $record->save();
                sleep(1);
            });

        $this->info('Locations resolved');
    }

    private function getLocationFromCoords($lat, $lng)
    {
        $response = Http::withHeaders([
            'User-Agent' => 'Laravel GPS'
        ])->get('https://nominatim.openstreetmap.org/reverse', [
            'lat' => $lat,
            'lon' => $lng,
            'format' => 'json',
            'accept-language' => 'ar'
        ]);

        $a = $response->json('address');

        $street = $a['road'] ?? null;
        $district = $a['suburb'] ?? $a['neighbourhood'] ?? null;
        $city = $a['city'] ?? $a['state'] ?? null;
        $country = $a['country'] ?? null;

        return implode(' – ', array_filter([$street, $district, $city, $country]));
    }
}

