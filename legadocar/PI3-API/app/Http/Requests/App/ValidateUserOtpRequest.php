<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateUserOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:6'],
            'purpose' => [
                'required',
                'string',
                Rule::in([
                    'email_change',
                    'account_deletion',
                    'change_plate_type',
                    'update_password',
                    'vehicle_deletion'
                ]),
            ],
        ];
    }
}
