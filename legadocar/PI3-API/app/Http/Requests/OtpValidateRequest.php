<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OtpValidateRequest extends FormRequest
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
            'code' => ['required', 'string', 'size:6'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'code' => 'código de verificação',
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'code.size'     => 'O código de verificação deve conter exatamente :size dígitos.',
        ];
    }
}
