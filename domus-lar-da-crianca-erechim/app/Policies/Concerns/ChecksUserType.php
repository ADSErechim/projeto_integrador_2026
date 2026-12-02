<?php

namespace App\Policies\Concerns;

use App\Models\User;

/**
 * Verificações de papel comuns às Policies. Cada Policy combina estas peças
 * e decide se também exige usuário ativo.
 */
trait ChecksUserType
{
    // Somente a coordenação ativa recebe acesso institucional amplo.
    protected function canViewEverything(User $user): bool
    {
        return $user->estaAtivo() && $user->possuiTipo(User::PAPEL_COORDENADOR);
    }

    // Verifica o papel social; cada Policy decide separadamente se também exige usuário ativo.
    protected function isSocialWorker(User $user): bool
    {
        return $user->possuiTipo(User::PAPEL_ASSISTENTE_SOCIAL);
    }

    // Considera apenas os papéis de psicólogo e médico cadastrados no sistema.
    protected function isHealthProfessional(User $user): bool
    {
        return $user->possuiAlgumPapel([User::PAPEL_PSICOLOGO, User::PAPEL_MEDICO]);
    }

    protected function isMedicalProfessional(User $user): bool
    {
        return $user->possuiTipo(User::PAPEL_MEDICO);
    }

    protected function isPsychologist(User $user): bool
    {
        return $user->possuiTipo(User::PAPEL_PSICOLOGO);
    }

    protected function hasHealthType(User $user, ?string $documentType): bool
    {
        return $this->isHealthProfessional($user)
            && $documentType !== null
            && $user->tipo_usuario === $documentType;
    }

    protected function isActive(User $user): bool
    {
        return $user->estaAtivo();
    }
}
