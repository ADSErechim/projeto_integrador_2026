<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class ServiceTypeResource extends JsonResource
{
    /**
     * @param $request
     *
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'name'        => $this->name,
            'identifier'  => $this->identifier,
            'description' => $this->description,
            'is_active'   => $this->is_active
        ];
    }
}
