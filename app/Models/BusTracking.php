<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Bus ;
use Illuminate\Support\Str ;



class BusTracking extends Model
{
    use HasFactory;

    protected $fillable =    [
        'uuid',
                'bus_id',
        'Latitude',
        'Longitude',
        'Altitude',
        'Speed',
        'Course',
        'Location',
        'Ignition',
        'Driver',
        'Ext_Battery',
        'Time',
        'Int_Battery',
        'Sats',
        'Sat_Status',
        'Odometer',
        'Media',
        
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
}
