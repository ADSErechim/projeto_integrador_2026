<?php

namespace App\Http\Resources\App;

use App\Models\MaintenanceAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MaintenanceAlert
 */
class MaintenanceAlertBasicResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'status'       => $this->status,
            'date_due'     => $this->date_due?->format('Y-m-d'),
            'mileage_due'  => $this->mileage_due,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'service_type' => $this->whenLoaded('serviceType', fn () => [
                'id'   => $this->serviceType->id,
                'name' => $this->serviceType->name,
            ]),
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
