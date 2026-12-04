<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVehicleRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return string[]
     */
    public function rules(): array
    {
        $vehicle = $this->route('vehicle');
        $currentMileage = $vehicle?->mileage ?? 0;

        return [
            'mileage' => 'required|integer|min:0|gte:' . $currentMileage,
            'color'   => 'sometimes|string|min:1|max:255',
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'mileage' => 'quilometragem',
            'color'   => 'cor',
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'mileage.gte' => 'A nova quilometragem deve ser maior ou igual à quilometragem atual (:value km).',
        ];
    }
}
