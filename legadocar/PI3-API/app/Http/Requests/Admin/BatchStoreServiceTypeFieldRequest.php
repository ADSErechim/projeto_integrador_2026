<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchStoreServiceTypeFieldRequest extends FormRequest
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
            'fields'                            => ['required', 'array', 'min:1'],
            'fields.*.name'                     => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/', 'distinct'],
            'fields.*.display_name'             => ['required', 'string', 'max:255'],
            'fields.*.field_type'               => ['required', 'string', Rule::in(['text', 'number', 'select', 'radio', 'checkbox', 'textarea', 'date', 'boolean'])],
            'fields.*.description'              => ['nullable', 'string', 'max:255'],
            'fields.*.options'                  => ['nullable', 'array'],
            'fields.*.required'                 => ['nullable', 'boolean'],
            'fields.*.required_if_field_filled' => ['nullable', 'string', 'max:255'],
            'fields.*.order'                    => ['nullable', 'integer', 'min:0'],
        ];
    }


    /**
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fields'                            => 'campos',
            'fields.*.name'                     => 'identificador do campo',
            'fields.*.display_name'             => 'nome de exibição',
            'fields.*.field_type'               => 'tipo do campo',
            'fields.*.description'              => 'descrição',
            'fields.*.options'                  => 'opções',
            'fields.*.required'                 => 'obrigatório',
            'fields.*.required_if_field_filled' => 'dependência de campo preenchido',
            'fields.*.order'                    => 'ordem',
        ];
    }

    /**
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fields.*.name.regex'    => 'O identificador deve conter apenas letras minúsculas, números e sublinhados (_), sem espaços ou caracteres especiais.',
            'fields.*.name.distinct' => 'Não podem existir dois campos com o mesmo identificador na lista.',
            'fields.*.field_type.in' => 'O tipo de campo selecionado é inválido. Tipos permitidos: text, number, select, radio, checkbox, textarea, date, boolean.',
        ];
    }
}
