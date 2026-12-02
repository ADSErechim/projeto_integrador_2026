<?php

namespace App\Policies;

use App\Models\FichaAcolhimento;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/**
 * Ficha de acolhimento: registrada pela equipe social e pela coordenação,
 * lida também pelos psicólogos; só o autor edita.
 */
class FichaAcolhimentoPolicy
{
    use ChecksUserType;

    // Leitura: coordenação, equipe social e psicólogos ativos. O psicólogo
    // atende o acolhido toda semana e precisa do contexto da chegada —
    // motivo, situação jurídica, condições físicas e emocionais. Só lê; não
    // cadastra nem altera.
    public function viewAny(User $user): bool
    {
        return $this->canViewEverything($user)
            || ($this->isActive($user) && ($this->isSocialWorker($user) || $this->isPsychologist($user)));
    }

    public function view(User $user, FichaAcolhimento $ficha): bool
    {
        return $this->viewAny($user);
    }

    // Registro: equipe social e coordenação, porque na prática o coordenador
    // também atende a chegada da criança. Separado de viewAny() para que
    // abrir a leitura a outra área não abra também o cadastro.
    public function create(User $user): bool
    {
        return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user));
    }

    // Apenas o usuário ativo que criou a ficha (dono do documento) pode editá-la,
    // pois ele é o responsável legal pelo preenchimento junto à coordenação.
    public function update(User $user, FichaAcolhimento $ficha): bool
    {
        return $this->create($user)
            && $ficha->assistente_social_id !== null
            && (int) $ficha->assistente_social_id === (int) $user->getKey();
    }

    public function delete(User $user, FichaAcolhimento $ficha): bool
    {
        return $this->canViewEverything($user);
    }
}
