<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksUserType;

/** Administração de colaboradores: só a coordenação ativa. */
class UserPolicy
{
    use ChecksUserType;

    // Somente a coordenação ativa administra colaboradores; não é permitido excluir a própria conta.
    public function viewAny(User $user): bool { return $this->canViewEverything($user) && $this->isActive($user); }
    public function view(User $user, User $model): bool { return $this->canViewEverything($user) && $this->isActive($user); }
    public function create(User $user): bool { return $this->canViewEverything($user) && $this->isActive($user); }
    public function update(User $user, User $model): bool { return $this->canViewEverything($user) && $this->isActive($user); }
    public function delete(User $user, User $model): bool { return $this->canViewEverything($user) && $user->id !== $model->id; }

    /**
     * Ativar ou desativar um colaborador.
     *
     * Separada de update() pela restrição de identidade: desativar a própria
     * conta trancaria a coordenação para fora do sistema no próximo clique,
     * já que o middleware de usuário ativo barra a requisição seguinte.
     *
     * A mesma regra garante que sempre reste ao menos um coordenador ativo:
     * só a coordenação alcança esta tela, e ninguém desativa a si mesmo.
     */
    public function alterarStatus(User $user, User $model): bool
    {
        return $this->canViewEverything($user) && $this->isActive($user) && $user->id !== $model->id;
    }

    /**
     * Definir uma senha provisória para outro colaborador.
     *
     * Nunca para a própria conta: a senha provisória prenderia a coordenação
     * na tela de troca, e quem sabe a própria senha a troca pelo menu do
     * usuário, informando a atual.
     */
    public function redefinirSenha(User $user, User $model): bool
    {
        return $this->canViewEverything($user) && $this->isActive($user) && $user->id !== $model->id;
    }
}
