<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminSettingController extends Controller
{
    /**
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Setting::query();

        if ($request->filled('group')) {
            $query->where('group', $request->input('group'));
        }

        if ($request->has('keys') && is_array($request->input('keys'))) {
            $query->whereIn('key', $request->input('keys'));
        }

        $settings = $query->get(
            [
                'id', 'group', 'key', 'display_name', 'description',
                'value', 'type', 'options', 'is_public', 'updated_at'
            ]
        );

        return $this->success(
            $settings,
            'Configurações listadas com sucesso.'
        );
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function batchUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'settings'         => 'required|array|min:1',
                'settings.*.key'   => 'required|string|exists:settings,key',
                'settings.*.value' => 'nullable|string',
            ]
        );

        DB::beginTransaction();

        try {
            $keys = array_column($validated['settings'], 'key');

            $settings = Setting::whereIn('key', $keys)
                ->get()
                ->keyBy('key');

            foreach ($validated['settings'] as $item) {
                $setting = $settings->get($item['key']);

                $setting?->update(
                    [
                        'value' => $item['value'],
                    ]
                );
            }

            DB::commit();

            return $this->success(
                null,
                'Configurações atualizadas com sucesso em lote.'
            );
        } catch (Throwable $e) {
            DB::rollBack();

            return $this->error(
                'Erro ao atualizar as configurações.',
                500,
                $e->getMessage()
            );
        }
    }
}
