<?php

namespace App\Http\Requests\Admin;

use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreInternalUserRequest extends FormRequest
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
            $this->merge(
                [
                    'document' => (string)$this->input('document')
                            |> (fn($val) => preg_replace('/[^0-9]/', '', $val))
                            |> strtoupper(...),
                ]
            );
        }
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
            'document' => [
                'required',
                'string',
                'unique:users,document',
                new CpfCnpj('CPF')
            ],
        ];
    }

    /**
     * @return array
     */
    public function attributes(): array
    {
        return [
            'name'     => 'nome',
            'email'    => 'e-mail',
            'password' => 'senha',
            'document' => 'CPF',
        ];
    }
}
