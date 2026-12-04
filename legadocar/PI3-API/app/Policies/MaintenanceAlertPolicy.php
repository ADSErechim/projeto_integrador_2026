<?php

namespace App\Policies;

use App\Models\MaintenanceAlert;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MaintenanceAlertPolicy
{
    /**
     * Validação de acesso para a visualização da manutenção.
     * Permitido apenas para o proprietário ATUAL do veículo.
     *
     * @param User $user
     * @param MaintenanceAlert $maintenance
     *
     * @return Response
     */
    public function view(User $user, MaintenanceAlert $maintenance): Response
    {
        return $this->isCurrentVehicleOwner($user, $maintenance)
            ? Response::allow()
            : Response::denyWithStatus(404);
    }

    /**
     * @param User $user
     * @param MaintenanceAlert $maintenance
     *
     * @return Response
     */
    public function update(User $user, MaintenanceAlert $maintenance): Response
    {
        return $this->canModify(
            $user,
            $maintenance,
            'Não é permitido alterar alertas de manutenções registradas por proprietários anteriores.'
        );
    }

    /**
     * @param User $user
     * @param Maintenance $maintenance
     *
     * @return Response
     */
    public function delete(User $user, Maintenance $maintenance): Response
    {
        return $this->canModify(
            $user,
            $maintenance,
            'Não é permitido excluir alertas de manutenções registradas por proprietários anteriores.'
        );
    }

    /**
     * @param User $user
     * @param MaintenanceAlert $maintenance
     * @param string $tamperingMessage
     *
     * @return Response
     */
    private function canModify(User $user, MaintenanceAlert $maintenance, string $tamperingMessage): Response
    {
        if (! $this->isCurrentVehicleOwner($user, $maintenance)) {
            return Response::denyWithStatus(404);
        }

        if ($user->id !== $maintenance->user_id) {
            return Response::deny($tamperingMessage, 403);
        }

        return Response::allow();
    }

    /**
     * @param User $user
     * @param MaintenanceAlert $maintenance
     *
     * @return bool
     */
    private function isCurrentVehicleOwner(User $user, MaintenanceAlert $maintenance): bool
    {
        return $user->id === $maintenance->vehicle->user_id;
    }
}
