<?php

namespace App\Http\Resources\App;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class MaintenanceFullResource extends JsonResource
{
    /**
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $currentUserId = auth('api')->id() ?? $request->user()?->id;
        $isAuthor = ($this->user_id === $currentUserId);

        return [
            'id'                => $this->id,
            'vehicle_id'        => $this->vehicle_id,
            'vehicle'           => $this->whenLoaded('vehicle', function () {
                return [
                    'id'    => $this->vehicle->id,
                    'model' => $this->vehicle->model,
                    'plate' => $this->vehicle->plate,
                ];
            }),
            'service_type'      => [
                'id'         => $this->service_type_id,
                'name'       => $this->serviceType?->name,
                'identifier' => $this->serviceType?->identifier,
            ],
            'description'       => $this->description,
            'cost'              => (float)$this->cost,
            'service_date'      => $this->service_date?->format('Y-m-d'),
            'mileage'           => $this->mileage,
            'is_author'         => $isAuthor,
            'registered_by'     => $isAuthor ? 'Você' : 'Proprietário Anterior',
            'payload'           => $this->payload ?? (object)[],
            'formatted_payload' => $this->formatPayload(),
            'attachments'       => $this->whenLoaded('maintenanceAttachments', function () use ($isAuthor) {
                return $this->maintenanceAttachments->map(function ($attachment) use ($isAuthor) {
                    return [
                        'id'            => $attachment->id,
                        'original_name' => $attachment->original_name,
                        'mime_type'     => $attachment->mime_type,
                        'file_size'     => $attachment->file_size,
                        'can_download'  => $isAuthor,
                        'url'           => $isAuthor
                            ? route('maintenances.attachments.download', $attachment->id)
                            : null,
                    ];
                });
            }),
            'created_at'        => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'        => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Mapeia as chaves internas do payload para os rótulos configurados no ServiceType.
     *
     * @return array<int, array{key: string, label: string, value: string}>
     */
    private function formatPayload(): array
    {
        $payload = $this->payload ?? [];

        if (empty($payload)) {
            return [];
        }

        $fields = $this->serviceType?->fields ?? collect();
        $mappedKeys = [];
        $formatted = [];

        foreach ($fields->sortBy('order') as $field) {
            if (
                !array_key_exists($field->name, $payload)
                || $payload[$field->name] === null
                || $payload[$field->name] === ''
            ) {
                continue;
            }

            $mappedKeys[] = $field->name;
            $formatted[] = [
                'key'   => $field->name,
                'label' => $field->display_name,
                'value' => $this->formatFieldValue($payload[$field->name], $field->field_type),
            ];
        }

        // Fallback caso algum campo tenha sido excluído permanentemente do ServiceType
        foreach ($payload as $key => $rawValue) {
            if (in_array($key, $mappedKeys, true) || $rawValue === null || $rawValue === '') {
                continue;
            }

            $formatted[] = [
                'key'   => $key,
                'label' => Str::headline((string)$key),
                'value' => $this->formatFieldValue($rawValue, is_bool($rawValue) ? 'boolean' : 'text'),
            ];
        }

        return $formatted;
    }

    /**
     * Formata o valor armazenado conforme o tipo do campo dinâmico.
     */
    private function formatFieldValue(mixed $rawValue, ?string $fieldType): string
    {
        return match ($fieldType) {
            'boolean' => filter_var($rawValue, FILTER_VALIDATE_BOOLEAN) ? 'Sim' : 'Não',
            default   => is_array($rawValue) ? implode(', ', $rawValue) : (string)$rawValue,
        };
    }
}
