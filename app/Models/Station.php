<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\RouteStation ;
use Illuminate\Support\Str ;
use App\Models\Route;
use App\Models\BusStationLog ;


class Station extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'StationName',
        'Latitude',
        'Longitude'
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
    
    

    public function busStationLogs()
    {
        return $this->hasMany(BusStationLog::class);
    }
  
   
    public function routesOrder()
    {
        return $this->belongsToMany(Route::class, 'route_stations')
            ->withPivot(['stopOrder', 'distance_to_next', 'time_to_next']) ;

    }


    public function routeStations()
    {
     return $this->hasmany(RouteStation::class);
    } 

    public function routes()
    {
        return $this->belongsToMany(Route::class,'route_stations','station_id','route_id');
    }
}
