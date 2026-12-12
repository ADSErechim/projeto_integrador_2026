<?php

namespace App\Policies;

use App\Models\AssinaturaDigital;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Assinaturas digitais: o titular e a coordenação. */
class AssinaturaDigitalPolicy
{
    use ChecksUserType;

    // O titular consulta a própria assinatura; a coordenação ativa consulta todas e é a única que pode alterar ou excluir.
    // A criação exige usuário ativo: coordenação, equipe social ou profissional de saúde.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) && $this->isActive($user); }
    public function view(User $user, AssinaturaDigital $assinatura): bool { return $this->canViewEverything($user) || $assinatura->usuario_id === $user->id; }
    public function create(User $user): bool { return $this->isActive($user) && ($this->canViewEverything($user) || $this->isSocialWorker($user) || $this->isPsychologist($user) || $this->isHealthProfessional($user)); }
    public function update(User $user, AssinaturaDigital $assinatura): bool { return $this->canViewEverything($user); }
    public function delete(User $user, AssinaturaDigital $assinatura): bool { return $this->canViewEverything($user); }
}
