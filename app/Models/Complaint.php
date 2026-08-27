<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Bus ;
use App\Models\User ;


class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'bus_id',
        'user_id',
        'type',
        'description',
        'status',
        'incidentDate',
        'tracking_code',
        'images'

    ];


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'images' => 'array',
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

    

    public function user()
    {
        return $this->belongsTo(User::class,'user_id') ;
    }

    public function bus()
    {
        return $this->belongsTo(Bus::class,'bus_id') ;
    }

}
