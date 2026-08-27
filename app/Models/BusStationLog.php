<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Bus ;
use App\Models\Route ;
use App\Models\Station ;
use App\Models\Trip ;

class BusStationLog extends Model
{
    use HasFactory;
    protected $fillable = [
        'uuid',
        'bus_id',
        'station_id',
        'route_id',
        'arrival_time',
        'departure_time',
        'stop_duration',
        'travel_time_from_prev',
        'station_order',
        'direction',
        'trip_id'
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

     public function bus()
    {
        return $this->belongsTo(Bus::class,'bus_id');
    }

    
     public function station()
    {
        return $this->belongsTo(Station::class,'station_id');
    }

     public function Route()
    {
        return $this->belongsTo(Route::class,'route_id');
    }

    public function Trip()
    {
        return $this->belongsTo(Trip::class,'trip_id');
    }
}
