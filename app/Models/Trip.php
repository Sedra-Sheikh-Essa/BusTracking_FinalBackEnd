<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Route ;
use App\Models\BusStationLog ;


class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'bus_id',
        'route_id',
        'startTime',
        'endTime',
        'DayDate',
        	
       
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

    public function bus()
    {
        return $this->belongsTo(Bus::class,'bus_id') ;
    }

    public function route()
    {
        return $this->belongsTo(Route::class,'bus_id') ;
    }

    public function BusStationLogs()
    {
     return $this->hasmany(BusStationLog::class);
    } 

    
}
