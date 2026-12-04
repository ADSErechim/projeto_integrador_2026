<?php

namespace App\Http\Resources\App;

use App\Models\ServiceType;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceBasicResource extends JsonResource
{
    /**
     * @param $request
     *
     * @return array
     */
    public function toArray($request): array
    {
        $serviceType = ServiceType::find($this->service_type_id);
        return [
            'id'           => $this->id,
            'vehicle_id'   => $this->vehicle_id,
            'cost'         => $this->cost,
            'service_date' => $this->service_date,
            'mileage'      => $this->mileage,
            'service_type' => [
                "identifier" => $serviceType->identifier,
                "name"       => $serviceType->name,
            ],
            'created_at'   => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at'   => $this->updated_at->format('Y-m-d H:i:s')
        ];
    }
}
