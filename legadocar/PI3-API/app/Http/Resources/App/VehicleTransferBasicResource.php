<?php

namespace App\Http\Resources\App;

use App\Models\VehicleTransfer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VehicleTransfer
 */
class VehicleTransferBasicResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;
        $isOwner = $this->current_owner_id === $userId;
        $counterpart = $isOwner ? $this->recipient : $this->currentOwner;

        return [
            'id'                  => $this->id,
            'role'                => $isOwner ? 'owner' : 'recipient',
            'status'              => $this->status,
            'initiated_by'        => $this->initiated_by,
            'vehicle'             => $this->whenLoaded('vehicle', fn () => [
                'id'    => $this->vehicle->id,
                'model' => $this->vehicle->model,
                'plate' => $this->vehicle->plate,
            ]),
            'counterpart'         => $counterpart ? [
                'id'    => $counterpart->id,
                'name'  => $counterpart->name,
                'email' => $counterpart->email,
            ] : null,
            'owner_validated'     => !is_null($this->owner_validated_at),
            'recipient_validated' => !is_null($this->recipient_validated_at),
            'expires_at'          => $this->expires_at?->toIso8601String(),
            'created_at'          => $this->created_at?->toIso8601String(),
        ];
    }
}
