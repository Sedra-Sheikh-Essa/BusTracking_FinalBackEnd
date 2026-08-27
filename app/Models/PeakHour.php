<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Route ;

class PeakHour extends Model
{
    use HasFactory;

    
    protected $fillable = [
        'uuid',
        'startTime',
        'endTime',
    	'isPeak',
        'route_id',	
        			
       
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
}
