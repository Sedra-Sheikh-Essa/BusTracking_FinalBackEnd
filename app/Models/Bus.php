<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Trip ;
use App\Models\Insurance ;
use App\Models\Complaint ;
use App\Models\Agency ;
use App\Models\Route ;
use App\Models\Driver ;
use App\Models\Maintenance ;
use App\Models\BusTracking ;
use App\Models\BusStationLog ;


class Bus extends Model
{
    use HasFactory;

    protected $fillable = [
            'uuid',
            'agency_id',
        	'driver_id',
        	'route_id',
        	'busNumber',
        	'capacity',
        	'status',
        	'is_insured'	,
          
       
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


    public function busTrackings()
    {
        return $this->hasMany(BusTracking::class);
    }

    public function position()
    {
        return $this->hasMany(Position::class) ;
    }
    
    public function trips()
    {
     return $this->hasMany(Trip::class);
    } 

    public function insurance()
    {
     return $this->hasOne(Insurance::class);
    } 

    public function complaints()
    {
     return $this->hasmany(Complaint::class);
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class,'agency_id') ;
    }

    public function route()
    {
        return $this->belongsTo(Route::class,'route_id') ;
    }
    

    public function driver()
    {
        return $this->belongsTo(Driver::class,'driver_id') ;
    }

    public function maintenances()
    {
     return $this->hasmany(Maintenance::class);
    } 
}
