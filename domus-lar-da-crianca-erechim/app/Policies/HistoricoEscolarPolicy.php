<?php

namespace App\Policies;

use App\Models\HistoricoEscolar;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Histórico escolar: equipe social e coordenação. */
class HistoricoEscolarPolicy
{
    use ChecksUserType;

    // A equipe social ativa consulta e mantém o histórico escolar; a coordenação ativa pode consultá-lo e excluí-lo.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, HistoricoEscolar $historico): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    public function update(User $user, HistoricoEscolar $historico): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    public function delete(User $user, HistoricoEscolar $historico): bool { return $this->canViewEverything($user); }
}
