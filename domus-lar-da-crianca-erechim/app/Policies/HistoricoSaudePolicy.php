<?php

namespace App\Policies;

use App\Models\HistoricoSaude;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Histórico de saúde: profissionais de saúde e coordenação. */
class HistoricoSaudePolicy
{
    use ChecksUserType;

    // Médicos e psicólogos ativos consultam e mantêm o histórico; a coordenação ativa pode consultá-lo e excluí-lo.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isHealthProfessional($user) && $this->isActive($user)); }
    public function view(User $user, HistoricoSaude $historico): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isHealthProfessional($user) && $this->isActive($user); }
    public function update(User $user, HistoricoSaude $historico): bool { return $this->isHealthProfessional($user) && $this->isActive($user); }
    public function delete(User $user, HistoricoSaude $historico): bool { return $this->canViewEverything($user); }
}
