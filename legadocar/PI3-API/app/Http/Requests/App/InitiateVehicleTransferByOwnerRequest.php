<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class InitiateVehicleTransferByOwnerRequest extends FormRequest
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
            'recipient_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'recipient_email' => 'e-mail do destinatário',
        ];
    }
}
