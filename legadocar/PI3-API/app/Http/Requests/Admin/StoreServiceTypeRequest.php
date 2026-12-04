<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceTypeRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'identifier'  => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_types', 'identifier')->withoutTrashed(),
            ],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'identifier'  => 'identificador',
            'name'        => 'nome',
            'description' => 'descrição',
            'is_active'   => 'status de ativação',
        ];
    }
}
