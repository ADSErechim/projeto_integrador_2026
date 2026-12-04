<?php

namespace App\Http\Resources\App;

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
        ];
    }
}
