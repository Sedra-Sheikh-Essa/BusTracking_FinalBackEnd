<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [

            'Agency' => $this->agency->name,
        	'Driver' => $this->driver->DriverName,
        	'Route' => $this->route->RouteName,
        	'BusNumber' => $this->busNumber,
        	'Capacity' => $this->capacity,
        	'Status' => $this->status,
        	'Is_insured' => $this->is_insured,
    
        
         
                ];    }
}
