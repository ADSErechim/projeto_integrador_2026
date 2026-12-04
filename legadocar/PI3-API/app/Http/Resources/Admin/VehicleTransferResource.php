<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'vehicle_id'             => $this->vehicle_id,
            'current_owner_id'       => $this->current_owner_id,
            'recipient_id'           => $this->recipient_id,
            'recipient_email'        => $this->recipient_email,
            'initiated_by'           => $this->initiated_by,
            'status'                 => $this->status,
            'is_expired'             => $this->status === 'expired'
                || ($this->status === 'pending' && $this->expires_at?->isPast()),
            'owner_validated_at'     => $this->owner_validated_at?->format('Y-m-d H:i:s'),
            'recipient_validated_at' => $this->recipient_validated_at?->format('Y-m-d H:i:s'),
            'failed_attempts'        => $this->failed_attempts,
            'expires_at'             => $this->expires_at?->format('Y-m-d H:i:s'),
            'vehicle'                => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id'          => $this->vehicle->id,
                'brand'       => $this->vehicle->brand,
                'model'       => $this->vehicle->model,
                'year'        => $this->vehicle->year,
                'plate'       => $this->vehicle->plate,
                'deleted_at'  => $this->vehicle->deleted_at?->format('Y-m-d H:i:s'),
            ] : null),
            'current_owner'          => $this->whenLoaded('currentOwner', fn () => $this->currentOwner ? [
                'id'            => $this->currentOwner->id,
                'name'          => $this->currentOwner->name,
                'email'         => $this->currentOwner->email,
                'document_type' => $this->currentOwner->document_type,
                'document'      => $this->currentOwner->document,
                'deleted_at'    => $this->currentOwner->deleted_at?->format('Y-m-d H:i:s'),
            ] : null),
            'recipient'              => $this->whenLoaded('recipient', fn () => $this->recipient ? [
                'id'            => $this->recipient->id,
                'name'          => $this->recipient->name,
                'email'         => $this->recipient->email,
                'document_type' => $this->recipient->document_type,
                'document'      => $this->recipient->document,
                'deleted_at'    => $this->recipient->deleted_at?->format('Y-m-d H:i:s'),
            ] : null),
            'created_at'             => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'             => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
