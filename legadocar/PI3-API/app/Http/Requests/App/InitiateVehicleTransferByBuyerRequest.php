<?php

namespace App\Http\Requests\App;

use App\Rules\PlateFormat;
use Illuminate\Foundation\Http\FormRequest;

class InitiateVehicleTransferByBuyerRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $this->merge(
            [
                'plate'   => $this->plate ? strtoupper(str_replace(['-', ' '], '', $this->plate)) : null,
                'renavam' => $this->renavam ? trim($this->renavam) : null,
            ]
        );
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'plate'   => [
                'required',
                'string',
                new PlateFormat(),
            ],
            'renavam' => ['nullable', 'string', 'size:11'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'plate'   => 'placa',
            'renavam' => 'Renavam',
        ];
    }
}
