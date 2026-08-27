<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traffic_data ;


class Street extends Model
{
    use HasFactory;
    			
    protected $fillable = [
        'streetName',
        'start_point',
        'end_point'
    ];


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [

    ];

    public function traffic_datas()
    {
     return $this->hasmany(Traffic_data::class);
    }
    
}
