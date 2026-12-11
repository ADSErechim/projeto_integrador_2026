<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceTypeRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array[]
     */
    public function rules(): array
    {
        return [
            'identifier'  => ['prohibited'],
            'name'        => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['sometimes', 'boolean'],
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

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'identifier.prohibited' => 'O identificador não pode ser alterado.',
        ];
    }
}
