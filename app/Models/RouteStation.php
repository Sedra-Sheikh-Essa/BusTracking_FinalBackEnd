<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Route ;
use App\Models\Station ;
use Illuminate\Support\Str ;


class RouteStation extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'station_id',
        'route_id',	
        'stopOrder'	,
        'distance_to_next' ,
        'time_to_next'
       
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


    public function route()
    {
        return $this->belongsTo(Route::class,'route_id') ;
    }

    public function station()
    {
        return $this->belongsTo(Station::class,'station_id') ;
    }
}
