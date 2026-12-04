<?php

namespace App\Http\Requests\App;

use Illuminate\Foundation\Http\FormRequest;

class UploadMaintenanceAttachmentRequest extends FormRequest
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
            'files'   => ['required', 'array', 'min:1', 'max:5'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'files'   => 'anexos',
            'files.*' => 'anexo',
        ];
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'files.min'   => 'Envie ao menos :min anexo.',
            'files.max'   => 'Você pode enviar no máximo :max arquivos por vez.',
            'files.*.max' => 'Cada anexo não pode ser maior que 10 MB.',
        ];
    }
}
