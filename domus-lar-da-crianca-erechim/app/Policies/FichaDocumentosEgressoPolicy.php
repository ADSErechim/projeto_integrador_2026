<?php

namespace App\Policies;

use App\Models\FichaDocumentosEgresso;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Ficha documental do egresso: segue o egresso, e só o autor dele edita. */
class FichaDocumentosEgressoPolicy
{
    use ChecksUserType;

    // A equipe social ativa cria e atualiza fichas; a coordenação ativa também pode alterá-las e excluí-las.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, FichaDocumentosEgresso $ficha): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->isSocialWorker($user) && $this->isActive($user); }
    // Apenas o autor do egresso vinculado (dono do documento) pode atualizar a ficha documental.
    public function update(User $user, FichaDocumentosEgresso $ficha): bool
    {
        $autorId = $ficha->egresso?->assistente_social_id;

        return $this->create($user)
            && $autorId !== null
            && (int) $autorId === (int) $user->getKey();
    }
    public function delete(User $user, FichaDocumentosEgresso $ficha): bool { return $this->canViewEverything($user); }
}
