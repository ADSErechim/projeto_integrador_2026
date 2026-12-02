<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Policies\Concerns\ChecksUserType;

/** Visita domiciliar: equipe social e coordenação; só o autor edita. */
class VisitaDomiciliarPolicy
{
    use ChecksUserType;

    // A equipe social ativa consulta, cria e atualiza visitas; a coordenação ativa pode consultá-las e excluí-las.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, VisitaDomiciliar $visita): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    // Apenas o usuário ativo que criou a visita (dono do documento) pode editá-la.
    public function update(User $user, VisitaDomiciliar $visita): bool
    {
        return $this->create($user)
            && $visita->assistente_social_id !== null
            && (int) $visita->assistente_social_id === (int) $user->getKey();
    }
    public function delete(User $user, VisitaDomiciliar $visita): bool { return $this->canViewEverything($user); }
}
