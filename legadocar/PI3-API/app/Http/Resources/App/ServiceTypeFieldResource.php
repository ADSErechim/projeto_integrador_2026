<?php

namespace App\Http\Resources\App;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceTypeFieldResource extends JsonResource
{
    /**
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'service_type_id'          => $this->service_type_id,
            'name'                     => $this->name,
            'display_name'             => $this->display_name,
            'field_type'               => $this->field_type,
            'description'              => $this->description,
            'options'                  => $this->options,
            'required'                 => (bool)$this->required,
            'required_if_field_filled' => $this->required_if_field_filled,
            'order'                    => (int)$this->order,
            'is_active'                => (bool)$this->is_active,
            'created_at'               => $this->created_at?->toIso8601String(),
            'updated_at'               => $this->updated_at?->toIso8601String(),
        ];
    }
}
