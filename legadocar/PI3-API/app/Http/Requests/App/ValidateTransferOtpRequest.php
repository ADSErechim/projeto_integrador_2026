<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class ValidateTransferOtpRequest extends FormRequest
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
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]+$/'],
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'code.required' => 'O código de verificação é obrigatório.',
            'code.string'   => 'O código de verificação deve ser um texto.',
            'code.size'     => 'O código de verificação deve conter exatamente :size dígitos.',
            'code.regex'    => 'O código de verificação deve conter apenas números.',
        ];
    }
}
