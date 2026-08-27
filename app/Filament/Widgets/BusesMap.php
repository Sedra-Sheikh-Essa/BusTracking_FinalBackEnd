<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class BusesMap extends Widget
{
    protected static string $view = 'filament.widgets.buses-map';
    protected int|string|array $columnSpan = 'full'; 
   /* public function getBuses() {
         return Bus::select('name', 'line', 'latitude', 'longitude', 'speed', 'status', 'last_station')
         ->get();

}*/
public function getBuses() {
       $bus = ['name'=>'nour','line'=>2,'latitude'=>2.13,'longitude'=>3.27,'status'=>'active','last_station'=>'كراج جنوبي'] ;
    return $bus ;
}

}
