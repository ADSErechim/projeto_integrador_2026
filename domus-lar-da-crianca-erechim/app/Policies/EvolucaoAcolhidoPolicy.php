<?php

namespace App\Policies;

use App\Models\EvolucaoAcolhido;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Evolução do acolhido: equipe social e coordenação. */
class EvolucaoAcolhidoPolicy
{
    use ChecksUserType;

    // A equipe social ativa cria e atualiza evoluções; a coordenação ativa pode consultá-las e excluí-las.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, EvolucaoAcolhido $evolucao): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    public function update(User $user, EvolucaoAcolhido $evolucao): bool { return $this->create($user); }
    public function delete(User $user, EvolucaoAcolhido $evolucao): bool { return $this->canViewEverything($user); }
}
