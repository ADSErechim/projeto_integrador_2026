<?php

namespace App\Policies;

use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MaintenancePolicy
{
    /**
     * Validação de acesso para a visualização da manutenção.
     * Permitido apenas para o proprietário ATUAL do veículo.
     *
     * @param User $user
     * @param Maintenance $maintenance
     *
     * @return Response
     */
    public function view(User $user, Maintenance $maintenance): Response
    {
        return $this->isCurrentVehicleOwner($user, $maintenance)
            ? Response::allow()
            : Response::denyWithStatus(404);
    }

    /**
     * @param User $user
     * @param Maintenance $maintenance
     *
     * @return Response
     */
    public function update(User $user, Maintenance $maintenance): Response
    {
        return $this->canModify(
            $user,
            $maintenance,
            'Não é permitido alterar manutenções registradas por proprietários anteriores.'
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
            'Não é permitido excluir manutenções registradas por proprietários anteriores.'
        );
    }

    /**
     * @param User $user
     * @param Maintenance $maintenance
     * @param string $tamperingMessage
     *
     * @return Response
     */
    private function canModify(User $user, Maintenance $maintenance, string $tamperingMessage): Response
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
     * @param Maintenance $maintenance
     *
     * @return bool
     */
    private function isCurrentVehicleOwner(User $user, Maintenance $maintenance): bool
    {
        return $user->id === $maintenance->vehicle->user_id;
    }
}
