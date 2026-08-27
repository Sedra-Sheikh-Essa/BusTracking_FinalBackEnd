<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str ;
use App\Models\Route ;
use App\Models\Street ;


class Traffic_data extends Model
{
    use HasFactory;
    		
    
    protected $fillable = [
       
        'route_id',
        'direction',
        'streetNumber',
        'streetOrderOnRoute',
        'street_id',
        'file_path'
        				
       
    ];


    public function route()
    {
        return $this->belongsTo(Route::class,'route_id') ;
    }

    public function street()
    {
        return $this->belongsTo(Street::class,'street_id') ;
    }
  

}
