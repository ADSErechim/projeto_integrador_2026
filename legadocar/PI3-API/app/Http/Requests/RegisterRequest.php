<?php

namespace App\Http\Requests;

use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
        if ($this->has('document')) {
            $this->merge([
                'document' => (string) $this->input('document')
                    |> (fn($val) => preg_replace('/[^A-Za-z0-9]/', '', $val))
                    |> strtoupper(...),
            ]);
        }

        if ($this->has('document_type')) {
            $this->merge([
                'document_type' => strtoupper($this->input('document_type')),
            ]);
        }
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'       => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
            'document_type'  => ['required', 'string', Rule::in(['CPF', 'CNPJ'])],
            'document'       => [
                'required',
                'string',
                'unique:users,document',
                new CpfCnpj($this->input('document_type'))
            ],
            'terms_accepted' => ['accepted'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'name'           => 'nome',
            'email'          => 'e-mail',
            'password'       => 'senha',
            'document_type'  => 'tipo de documento',
            'document'       => 'documento',
            'terms_accepted' => 'termos de uso',
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'document_type.in'        => 'O tipo de documento deve ser CPF ou CNPJ.',
            'terms_accepted.accepted' => 'Você precisa aceitar os termos de uso para continuar.',
        ];
    }
}
