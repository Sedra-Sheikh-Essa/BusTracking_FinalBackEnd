<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User  ;

class Saved_place extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'address',
        'Latitude' ,
        'Longitude'
    ];

    public function user()
    {
        return $this->belongsTo(User::class,'user_id') ;
    }

}
