<?php

namespace App\Http\Resources\App;

use App\Models\MaintenanceAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MaintenanceAlert
 */
class MaintenanceAlertFullResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->title,
            'description'     => $this->description,
            'status'          => $this->status,
            'date_due'        => $this->date_due?->format('Y-m-d'),
            'mileage_due'     => $this->mileage_due,
            'maintenance_id'  => $this->maintenance_id,
            'completed_at'    => $this->completed_at?->toIso8601String(),

            // Chaves estrangeiras diretas
            'vehicle_id'      => $this->vehicle_id,
            'user_id'         => $this->user_id,
            'service_type_id' => $this->service_type_id,

            // Relacionamentos condicionais quando carregados
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id'      => $this->vehicle->id,
                'plate'   => $this->vehicle->plate,
                'mileage' => $this->vehicle->mileage,
            ]),

            'service_type' => $this->whenLoaded('serviceType', fn () => [
                'id'   => $this->serviceType->id,
                'name' => $this->serviceType->name,
            ]),

            'user' => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
            ]),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
