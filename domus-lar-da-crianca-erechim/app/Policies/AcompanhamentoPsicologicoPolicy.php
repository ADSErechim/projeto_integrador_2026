<?php

namespace App\Policies;

use App\Models\AcompanhamentoPsicologico;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/**
 * Acompanhamento psicológico: sigilo profissional.
 *
 * Psicólogos ativos registram e leem; a coordenação lê, como em todo o
 * sistema, e é quem monta os relatórios que seguem para a Vara. A equipe
 * social e o médico NÃO leem — diferente da evolução, que a equipe social
 * acompanha. Foi esse o motivo de o acompanhamento ter tabela própria.
 *
 * Qualquer psicólogo lê o acompanhamento de qualquer acolhido, e não só os
 * próprios: a equipe atende em revezamento, e quem pega o caso precisa do
 * histórico das sessões anteriores.
 */
class AcompanhamentoPsicologicoPolicy
{
    use ChecksUserType;

    public function viewAny(User $user): bool
    {
        return $this->canViewEverything($user) || ($this->isPsychologist($user) && $this->isActive($user));
    }

    public function view(User $user, AcompanhamentoPsicologico $acompanhamento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isPsychologist($user) && $this->isActive($user);
    }

    // Só quem escreveu altera o próprio registro: o relato é assinado.
    public function update(User $user, AcompanhamentoPsicologico $acompanhamento): bool
    {
        return $this->create($user) && (int) $acompanhamento->psicologo_id === (int) $user->getKey();
    }

    public function delete(User $user, AcompanhamentoPsicologico $acompanhamento): bool
    {
        return $this->canViewEverything($user);
    }
}
