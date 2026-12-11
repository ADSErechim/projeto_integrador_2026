<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $action = match ($this->event) {
            'created'       => 'Cadastrou',
            'updated'       => 'Atualizou',
            'deleted'       => 'Excluiu',
            'soft_deleted'  => 'Excluiu',
            'restored'      => 'Restaurou',
            default         => ucfirst((string)$this->event),
        };

        $entityType = class_basename($this->auditable_type);

        $entity = match ($entityType) {
            'Vehicle'          => 'Veículo',
            'Maintenance'      => 'Manutenção',
            'VehicleTransfer'  => 'Transferência',
            'InviteRequest'    => 'Convite de Transferência',
            'ServiceType'      => 'Tipo de Serviço',
            'ServiceTypeField' => 'Campo de Serviço',
            'Setting'          => 'Configuração',
            'User'             => 'Usuário',
            'MaintenanceAlert' => 'Alerta de Manutenção',
            default            => $entityType,
        };

        $isDeletedUser = $entityType === 'User'
            && str_contains((string) $this->auditable?->email, 'deleted_');

        return [
            'id'          => $this->id,
            'summary'     => "{$action} {$entity} #{$this->auditable_id}",
            'event'       => $this->event,
            'entity'      => $entity,
            'entity_type' => $entityType,
            'entity_id'   => $this->auditable_id,
            'old_values'  => $this->anonymizeSensitiveFields($this->old_values, $isDeletedUser),
            'new_values'  => $this->anonymizeSensitiveFields($this->new_values, $isDeletedUser),
            'ip_address'  => $this->ip_address,
            'user_agent'  => $this->user_agent,
            'user'        => $this->whenLoaded('user', fn () => $this->user ? [
                'id'    => $this->user->id,
                'name'  => str_contains((string) $this->user->email, 'deleted_') ? '[ANONIMIZADO]' : $this->user->name,
                'email' => str_contains((string) $this->user->email, 'deleted_') ? '[ANONIMIZADO]' : $this->user->email,
            ] : null),
            'created_at'  => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function anonymizeSensitiveFields(mixed $values, bool $isDeletedUser = false): array|object
    {
        if (empty($values) || ! is_array($values)) {
            return (object) [];
        }

        if ($isDeletedUser) {
            return array_map(
                fn ($value) => filled($value) ? '[ANONIMIZADO]' : $value,
                $values
            );
        }

        if (isset($values['renavam']) && filled($values['renavam'])) {
            $values['renavam'] = Str::mask((string) $values['renavam'], '*', 0);
        }

        return $values;
    }
}
