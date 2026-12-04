<?php

namespace App\Http\Resources\App;

use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    /**
     * @param $request
     *
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'type'       => $this->type,
            'brand'      => $this->brand,
            'brand_code' => $this->brand_code,
            'model'      => $this->model,
            'year'       => $this->year,
            'plate'      => $this->plate,
            'mileage'    => $this->mileage,
            'color'      => $this->color,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s')
        ];
    }
}
