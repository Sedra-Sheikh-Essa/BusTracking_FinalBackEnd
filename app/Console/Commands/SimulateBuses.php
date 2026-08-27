<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Events\BusPositionUpdated;

class SimulateBuses extends Command
{

    protected $signature='simulate:buses';



    private function distance(
    $lat1,$lon1,
    $lat2,$lon2
    ){
    
    $R=6371000;
    
    $dLat=deg2rad($lat2-$lat1);
    $dLon=deg2rad($lon2-$lon1);

    
$a=
sin($dLat/2)**2 +
cos(deg2rad($lat1)) *
cos(deg2rad($lat2)) *
sin($dLon/2)**2;

$c=2*atan2(
sqrt($a),
sqrt(1-$a)
);

return $R*$c;

}

    


private function nearestPointIndex(
    $busLat,
    $busLon,
    $coords
    ){
    
    $nearest=0;
    $min=PHP_FLOAT_MAX;
    
    foreach($coords as $i=>$point){
    
    $d=$this->distance(
    $busLat,
    $busLon,
    $point[0],
    $point[1]
    );
    
    if($d<$min){
    
    $min=$d;
    $nearest=$i;
    
    }
    
    }
    
    return $nearest;
    
    }

    
public function handle()
{

$route=json_decode(
file_get_contents(
'http://bustracking33.test/api/route-segment?from=91&to=97'
),
true
);

$coords=
$route['data'][0]['coords'];

$elapsed=0;



while(true){

$buses=json_decode(
file_get_contents(
'http://bustracking.test/api/find-buses?from=91&to=97'
),
true
);



foreach($buses['buses'] as $bus){


$eta=$bus['eta']['bus_to_destination'];

list($m,$s)=explode(':',$eta);

$etaSeconds=
($m*60)+$s;



$startIndex=
$this->nearestPointIndex(
$bus['position']['lat'],
$bus['position']['lon'],
$coords
);



$remainingPoints=
(count($coords)-1)-$startIndex;



$progress=min(
$elapsed/$etaSeconds,
1
);



$exactIndex=
$startIndex+
($remainingPoints*$progress);



$index1=floor($exactIndex);

$index2=min(
$index1+1,
count($coords)-1
);



$fraction=
$exactIndex-$index1;



$lat=
$coords[$index1][0]+
(
($coords[$index2][0]-
$coords[$index1][0])
*$fraction
);


$lon=
$coords[$index1][1]+
(
($coords[$index2][1]-
$coords[$index1][1])
*$fraction
);



event(
new BusPositionUpdated([
'bus_id'=>$bus['bus_id'],
'lat'=>$lat,
'lon'=>$lon
])
);



}

$elapsed++;

usleep(300000);

}

}

}

    
    
