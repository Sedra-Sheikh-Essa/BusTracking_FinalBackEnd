<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
              'id'=> $this->id,
            'RouteName'=> $this->RouteName,
            'destenation' =>$this->destenation ,
            'selection_count' => $this->selection_count
         
                ];
    }
}
