<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Access\Response;

class VehiclePolicy
{
    /**
     * @param User $user
     * @param Vehicle $vehicle
     *
     * @return Response
     */
    public function view(User $user, Vehicle $vehicle): Response
    {
        return $this->authorizeOwner($user, $vehicle);
    }

    /**
     * @param User $user
     * @param Vehicle $vehicle
     *
     * @return Response
     */
    public function update(User $user, Vehicle $vehicle): Response
    {
        return $this->authorizeOwner($user, $vehicle);
    }

    /**
     * @param User $user
     * @param Vehicle $vehicle
     *
     * @return Response
     */
    public function delete(User $user, Vehicle $vehicle): Response
    {
        return $this->authorizeOwner($user, $vehicle);
    }

    /**
     * @param User $user
     * @param Vehicle $vehicle
     *
     * @return Response
     */
    public function addMaintenance(User $user, Vehicle $vehicle): Response
    {
        return $this->authorizeOwner($user, $vehicle);
    }

    /**
     * @param User $user
     * @param Vehicle $vehicle
     *
     * @return Response
     */
    private function authorizeOwner(User $user, Vehicle $vehicle): Response
    {
        return $user->id === $vehicle->user_id
            ? Response::allow()
            : Response::denyWithStatus(404);
    }
}
