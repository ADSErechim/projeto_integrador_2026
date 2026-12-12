<?php

namespace App\Policies;

use App\Models\Anamnese;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Anamnese: profissionais de saúde e coordenação. */
class AnamnesePolicy
{
    use ChecksUserType;

    // Profissionais de saúde ativos consultam e mantêm anamneses; a coordenação ativa pode consultá-las e excluí-las.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isHealthProfessional($user) && $this->isActive($user)); }
    public function view(User $user, Anamnese $anamnese): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isHealthProfessional($user) && $this->isActive($user); }
    public function update(User $user, Anamnese $anamnese): bool { return $this->isHealthProfessional($user) && $this->isActive($user); }
    public function delete(User $user, Anamnese $anamnese): bool { return $this->canViewEverything($user); }
}
