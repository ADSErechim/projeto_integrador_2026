<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceAlertRequest extends FormRequest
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
            'title'           => ['sometimes', 'required', 'string', 'max:255'],
            'description'     => ['sometimes', 'required', 'string'],
            'service_type_id' => ['nullable', 'integer', Rule::exists('service_types', 'id')],
            'date_due'        => ['nullable', 'date'],
            'mileage_due'     => ['nullable', 'integer', 'min:0'],
            'status'          => ['sometimes', 'string', Rule::in(['pending', 'completed', 'cancelled'])],
            'maintenance_id'  => [
                'sometimes',
                'exclude_unless:status,completed',
                'nullable',
                'integer',
                Rule::exists('maintenances', 'id'),
            ],
        ];
    }

    /**
     * Trata efeitos colaterais após validar
     */
    protected function passedValidation(): void
    {
        if ($this->has('status') && $this->input('status') === 'completed' && !$this->has('completed_at')) {
            $this->merge(
                [
                    'completed_at' => now(),
                ]
            );
        }
    }
}
