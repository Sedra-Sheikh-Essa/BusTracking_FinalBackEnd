<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany; // ✅ أضف هذا
use Illuminate\Support\Str;
use App\Models\Bus;
use App\Models\DriverDay;
use App\Models\Rating;
use App\Models\Complaint;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'DriverName',
        'email',
        'phone',
        'age',
        'EmploymentDate',
        'LicenseNumber',
        'YearOfExperience',
        'status',
        'rate',
        'text',
        'type'
    ];

    protected $casts = [];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = Str::uuid();
        });
        static::updating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid();
            }
        });
    }

    public function complaints()
{
    return $this->hasManyThrough(
        Complaint::class,
        Bus::class,
        'driver_id',
        'bus_id',
        'id',
        'id'
    );
}

    public function driverComplaints()
    {
        return $this->complaints()
            ->where('complaints.type', 'driver')
            ->whereIn('complaints.status', ['pending', 'inprogress']);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'driver_id')
            ->where('ratings.type', 'driver');
    }

    public function bus(): HasMany
    {
        return $this->hasMany(Bus::class);
    }

    public function driverDays(): HasMany
    {
        return $this->hasMany(DriverDay::class);
    }
}