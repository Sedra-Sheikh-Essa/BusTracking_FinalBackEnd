<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\RouteStation ;
use App\Models\Trip ;
use App\Models\Buses ;
use App\Models\PeakHour ;
use App\Models\Station ;
use APP\Models\BusStationLog ;
use App\Models\Traffic_data ;

class Route extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'RouteName',
        'destenation',
        'selection_count'
       
    ];


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [

    ];

    protected static function boot(){
        parent::boot() ;
        static::creating(function($model){
            $model->uuid = Str::uuid() ;
        });
        static::updating(function($model){
            if(empty($model->uuid)){
                $model->uuid = Str::uuid() ;
            }
        });
    } 


    public function traffic_datas()
    {
     return $this->hasmany(Traffic_data::class);
    }


    public function busStationLogs()
    {
        return $this->hasMany(BusStationLog::class);
    }


     public function stationsOrder()
    {
        return $this->belongsToMany(Station::class, 'route_stations')
        ->withPivot(['stopOrder', 'distance_to_next', 'time_to_next'])
            ->orderBy('route_stations.stopOrder');
    }


    public function routeStations()
    {
     return $this->hasmany(RouteStation::class);
    } 


    public function trips()
    {
     return $this->hasmany(Trip::class);
    } 
    
    public function buses()
    {
     return $this->hasmany(Bus::class);
    } 


    public function peakHour()
    {
     return $this->hasmany(PeakHour::class);
    }
    
    public function stations()
    {
        return $this->belongsToMany(Station::class,'route_stations','route_id','station_id');
    }

}

