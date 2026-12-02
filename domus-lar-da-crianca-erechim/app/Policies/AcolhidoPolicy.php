<?php

namespace App\Policies;

use App\Models\Acolhido;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Cadastro do acolhido: equipe social e coordenação. */
class AcolhidoPolicy
{
    use ChecksUserType;

    // Equipe social e coordenação ativas consultam e mantêm acolhidos; só a
    // coordenação exclui.
    //
    // A criação acompanha FichaAcolhimentoPolicy: registrar um acolhimento
    // cria o acolhido e a ficha na mesma transação, então restringir um dos
    // dois barraria o fluxo inteiro.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) || ($this->isSocialWorker($user) && $this->isActive($user)); }
    public function view(User $user, Acolhido $acolhido): bool { return $this->viewAny($user); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, Acolhido $acolhido): bool { return $this->viewAny($user); }
    public function delete(User $user, Acolhido $acolhido): bool { return $this->canViewEverything($user); }
}
