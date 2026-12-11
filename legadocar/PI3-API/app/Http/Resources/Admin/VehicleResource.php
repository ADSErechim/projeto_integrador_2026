<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'user_id'                  => $this->user_id,
            'type'                     => $this->type,
            'brand'                    => $this->brand,
            'brand_code'               => $this->brand_code,
            'model'                    => $this->model,
            'year'                     => $this->year,
            'plate'                    => $this->plate,
            'has_renavam'              => filled($this->renavam),
            'mileage'                  => $this->mileage,
            'color'                    => $this->color,
            'maintenances_count'       => $this->whenCounted('maintenances'),
            'maintenance_alerts_count' => $this->whenCounted('maintenanceAlerts'),
            'transfers_count'          => $this->whenCounted('transfers'),
            'user'                     => $this->whenLoaded('user', fn () => [
                'id'            => $this->user->id,
                'name'          => $this->user->name,
                'email'         => $this->user->email,
                'document_type' => $this->user->document_type,
                'document'      => $this->user->document,
                'deleted_at'    => $this->user->deleted_at?->format('Y-m-d H:i:s'),
            ]),
            'active_transfer'          => $this->whenLoaded('activeTransfer', fn () => $this->activeTransfer ? [
                'id'           => $this->activeTransfer->id,
                'status'       => $this->activeTransfer->status,
                'initiated_by' => $this->activeTransfer->initiated_by,
                'expires_at'   => $this->activeTransfer->expires_at?->format('Y-m-d H:i:s'),
                'created_at'   => $this->activeTransfer->created_at?->format('Y-m-d H:i:s'),
            ] : null),
            'created_at'               => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'               => $this->updated_at?->format('Y-m-d H:i:s'),
            'deleted_at'               => $this->deleted_at?->format('Y-m-d H:i:s'),
        ];
    }
}
