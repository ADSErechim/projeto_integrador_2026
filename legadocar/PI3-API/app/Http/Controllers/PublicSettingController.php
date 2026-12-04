<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class PublicSettingController extends Controller
{
    /**
     * Retorna os termos de uso e a política de privacidade.
     */
    public function legal(): JsonResponse
    {
        $settings = Setting::where('is_public', true)
            ->whereIn('key', ['terms_of_use', 'privacy_policy'])
            ->get(['key', 'display_name', 'value', 'updated_at'])
            ->keyBy('key');

        return $this->success(
            $settings,
            'Configurações legais recuperadas com sucesso.'
        );
    }

    /**
     * Retorna uma configuração pública específica pelo key.
     */
    public function show(string $key): JsonResponse
    {
        $setting = Setting::where('is_public', true)
            ->where('key', $key)
            ->first(['key', 'display_name', 'value', 'updated_at']);

        if (!$setting) {
            return $this->error(
                'Configuração não encontrada ou não disponível publicamente.',
                404
            );
        }

        return $this->success(
            $setting,
            'Configuração recuperada com sucesso.'
        );
    }
}
