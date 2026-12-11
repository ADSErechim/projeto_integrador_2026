<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'email'          => $this->email,
            'document_type'  => $this->document_type,
            'document'       => $this->document,
            'roles'          => $this->getRoleNames(),
            'vehicles_count' => $this->whenCounted('vehicles'),
            'vehicles'       => $this->whenLoaded('vehicles', function () {
                return $this->vehicles->map(fn ($vehicle) => [
                    'id'      => $vehicle->id,
                    'brand'   => $vehicle->brand,
                    'model'   => $vehicle->model,
                    'plate'   => $vehicle->plate,
                    'year'    => $vehicle->year,
                    'mileage' => $vehicle->mileage,
                ]);
            }),
            'is_deleted'     => filled($this->deleted_at),
            'created_at'     => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'     => $this->updated_at?->format('Y-m-d H:i:s'),
            'deleted_at'     => $this->deleted_at?->format('Y-m-d H:i:s'),
        ];
    }
}
