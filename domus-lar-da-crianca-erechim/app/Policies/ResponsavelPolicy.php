<?php

namespace App\Policies;

use App\Models\Responsavel;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Responsáveis do acolhido: equipe social e coordenação. */
class ResponsavelPolicy
{
    use ChecksUserType;

    // A equipe social ativa consulta e mantém responsáveis; a coordenação ativa pode consultá-los e excluí-los.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, Responsavel $responsavel): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    public function update(User $user, Responsavel $responsavel): bool { return $this->create($user); }
    public function delete(User $user, Responsavel $responsavel): bool { return $this->canViewEverything($user); }
}
