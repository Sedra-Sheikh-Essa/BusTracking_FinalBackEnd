<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Bus ;
use Carbon\Carbon ;


class Insurance extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'bus_id',	
        'insuranceProvider',	
        'policyNumber',	
        'coverageType',
        'startDate',	
        'ExpireDate',	
        'premuimAmount',	 
        'status',	
        'text'	
       
    ];


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'ExpireDate' => 'date',
        'startDate' => 'date'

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

    public function checkExpiration(){
      
       
        if($this->ExpireDate < now() && $this->status !== 'expired'){
            $this->status = 'expired' ;
          
        } 
        elseif($this->ExpireDate > now() && $this->status == 'pending'){
            $this->status = 'active' ;
          
        }

        $this->save() ;
    }

    protected static function booted()
{
    // إنشاء تأمين
    static::created(function ($insurance) {

        $insurance->bus->update([
            'is_insured' => 1
        ]);
    });

    // حذف تأمين
    static::deleted(function ($insurance) {

        $insurance->bus->update([
            'is_insured' => 0
        ]);
    });

}
    
    
}
