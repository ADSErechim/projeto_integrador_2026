<?php

namespace App\Http\Requests\App;

use App\Rules\PlateFormat;
use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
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
            'type'       => ['required', 'string', 'in:car,motorcycle,truck'],
            'brand'      => ['required', 'string', 'max:255'],
            'brand_code' => ['required', 'string', 'max:4'],
            'model'      => ['required', 'string', 'max:255'],
            'year'       => ['required', 'integer', 'digits:4', 'min:1900', 'max:' . (date('Y') + 1)],
            'mileage'    => ['required', 'integer', 'min:0'],
            'color'      => ['required', 'string', 'min:1', 'max:255'],
            'plate'      => [
                'required',
                'string',
                new PlateFormat(),
            ],
            'renavam'    => ['required', 'string', 'size:11'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'type'       => 'tipo de veículo',
            'brand'      => 'marca',
            'brand_code' => 'código da marca',
            'model'      => 'modelo',
            'year'       => 'ano',
            'mileage'    => 'quilometragem',
            'color'      => 'cor',
            'plate'      => 'placa',
            'renavam'    => 'Renavam',
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'type.in'     => 'O tipo de veículo selecionado é inválido (permitidos: car, motorcycle, truck).',
            'year.min'    => 'O ano não pode ser anterior a :min.',
            'year.max'    => 'O ano não pode ser posterior a :max.',
            'mileage.min' => 'A quilometragem não pode ser negativa.',
        ];
    }
}
