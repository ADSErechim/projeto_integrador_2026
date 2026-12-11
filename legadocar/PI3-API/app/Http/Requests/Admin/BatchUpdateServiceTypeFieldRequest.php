<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchUpdateServiceTypeFieldRequest extends FormRequest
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
        $serviceTypeId = $this->route('service_type');

        return [
            'fields'                            => ['required', 'array', 'min:1'],
            'fields.*.id'                       => [
                'required',
                'integer',
                Rule::exists('service_type_fields', 'id')->where('service_type_id', $serviceTypeId),
            ],
            'fields.*.display_name'             => ['sometimes', 'required', 'string', 'max:255'],
            'fields.*.field_type'               => ['sometimes', 'required', 'string', Rule::in(['text', 'number', 'select', 'radio', 'checkbox', 'textarea', 'date', 'boolean'])],
            'fields.*.description'              => ['nullable', 'string', 'max:255'],
            'fields.*.options'                  => ['nullable', 'array'],
            'fields.*.required'                 => ['sometimes', 'boolean'],
            'fields.*.required_if_field_filled' => ['nullable', 'string', 'max:255'],
            'fields.*.order'                    => ['sometimes', 'integer', 'min:0'],
            'fields.*.is_active'                => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array
     */
    public function attributes(): array
    {
        return [
            'fields'                            => 'campos',
            'fields.*.id'                       => 'ID do campo',
            'fields.*.display_name'             => 'nome de exibição',
            'fields.*.field_type'               => 'tipo do campo',
            'fields.*.description'              => 'descrição',
            'fields.*.options'                  => 'opções',
            'fields.*.required'                 => 'obrigatório',
            'fields.*.required_if_field_filled' => 'dependência de campo preenchido',
            'fields.*.order'                    => 'ordem',
            'fields.*.is_active'                => 'status de ativação',
        ];
    }

    /**
     * @return array
     */
    public function messages(): array
    {
        return [
            'fields.*.id.exists'     => 'O campo selecionado é inválido ou não pertence a este tipo de serviço.',
            'fields.*.field_type.in' => 'O tipo de campo selecionado é inválido. Tipos permitidos: text, number, select, radio, checkbox, textarea, date, boolean.',
        ];
    }
}
