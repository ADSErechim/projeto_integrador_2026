<?php

namespace App\Policies;

use App\Models\Egresso;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Documento de egresso: equipe social e coordenação; só o autor edita. */
class EgressoPolicy
{
    use ChecksUserType;

    // Usuários sociais ativos consultam, criam e atualizam egressos; a coordenação ativa pode consultá-los e excluí-los.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, Egresso $egresso): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    // Apenas o usuário ativo que criou o egresso (dono do documento) pode editá-lo.
    public function update(User $user, Egresso $egresso): bool
    {
        return $this->create($user)
            && $egresso->assistente_social_id !== null
            && (int) $egresso->assistente_social_id === (int) $user->getKey();
    }
    public function delete(User $user, Egresso $egresso): bool { return $this->canViewEverything($user); }
}
