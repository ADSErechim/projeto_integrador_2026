<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['required', 'string'],
            'service_type_id' => ['nullable', 'integer', Rule::exists('service_types', 'id')],
            'date_due' => [
                'nullable',
                'date',
                'required_without:mileage_due',
            ],
            'mileage_due' => [
                'nullable',
                'integer',
                'min:0',
                'required_without:date_due',
            ],
        ];
    }

    /**
     * Mensagens de erro customizadas.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_due.required_without'    => 'Informe a data prevista ou a quilometragem para o alerta.',
            'mileage_due.required_without' => 'Informe a quilometragem prevista ou a data para o alerta.',
        ];
    }
}
