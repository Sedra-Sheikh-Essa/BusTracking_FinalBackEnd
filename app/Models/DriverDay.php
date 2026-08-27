<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Driver ;


class DriverDay extends Model
{
    use HasFactory;

    
    protected $fillable = [
        'uuid',
        'worksDay',
        'holidayDay',
        'startTime',
        'endTime',
        'driver_id'
       
    ];


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [

        'worksDay' => 'array' ,
        'holidayDay' => 'array'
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

    public function driver()
    {
        return $this->belongsTo(Driver::class,'driver_id') ;
    }

}
