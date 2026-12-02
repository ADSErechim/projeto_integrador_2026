<?php

namespace App\Policies;

use App\Models\PlanoIndividualAtendimento;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** PIA: equipe social e coordenação. */
class PlanoIndividualAtendimentoPolicy
{
    use ChecksUserType;

    // A equipe social ativa consulta, cria e atualiza o PIA; a coordenação ativa pode consultá-lo e excluí-lo.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, PlanoIndividualAtendimento $pia): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    public function update(User $user, PlanoIndividualAtendimento $pia): bool { return $this->create($user); }
    public function delete(User $user, PlanoIndividualAtendimento $pia): bool { return $this->canViewEverything($user); }
}
