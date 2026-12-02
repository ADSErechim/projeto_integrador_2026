<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Colaborador da instituição. A tabela é "Usuario", o login é pelo CPF e a
 * senha fica na coluna "senha".
 *
 * Cada usuário tem um único papel (tipo_usuario), um dos PAPEL_* abaixo.
 * Não há exclusão: quem deixa a equipe é desativado (status INATIVO) e
 * continua como autor dos documentos que produziu.
 *
 * senhaProvisoria marca a senha definida pela coordenação (no cadastro ou
 * numa redefinição). Enquanto ela estiver marcada, o usuário só alcança a
 * tela de troca de senha — ver GarantirSenhaDefinida.
 */
#[Fillable(['nome', 'cpf', 'email', 'senha', 'senhaProvisoria', 'telefone', 'status', 'dataCadastro', 'dataAtualizado', 'tipo_usuario', 'crm', 'especialidade', 'cress', 'crp', 'matriculaFuncional'])]
#[Hidden(['senha'])]
class User extends Authenticatable
{
    public const PAPEL_COORDENADOR = 'COORDENADOR';

    public const PAPEL_ASSISTENTE_SOCIAL = 'ASSISTENTE_SOCIAL';

    public const PAPEL_PSICOLOGO = 'PSICOLOGO';

    public const PAPEL_MEDICO = 'MEDICO';

    // O PostgreSQL diferencia "Usuario" de usuario e não aplica a pluralização do Laravel.
    protected $table = 'Usuario';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            // O cast gera o hash na gravação e permite comparar a senha no login.
            'senha' => 'hashed',
            'senhaProvisoria' => 'boolean',
            'dataCadastro' => 'date',
            'dataAtualizado' => 'date',
        ];
    }

    public function getAuthPasswordName(): string
    {
        // O Authenticatable usa este nome para localizar a senha armazenada.
        return 'senha';
    }

    /** Nome do papel para exibição; um valor fora da lista sai como foi gravado. */
    public function rotuloTipoUsuario(): string
    {
        return match ($this->tipo_usuario) {
            self::PAPEL_COORDENADOR => 'Coordenador',
            self::PAPEL_ASSISTENTE_SOCIAL => 'Assistente Social',
            self::PAPEL_PSICOLOGO => 'Psicólogo',
            self::PAPEL_MEDICO => 'Médico',
            default => (string) $this->tipo_usuario,
        };
    }

    /** O papel do usuário é exatamente $tipo (uma das constantes PAPEL_*). */
    public function possuiTipo(string $tipo): bool
    {
        return $this->tipo_usuario === $tipo;
    }

    /** @param  array<int, string>  $papeis  Constantes PAPEL_*. */
    public function possuiAlgumPapel(array $papeis): bool
    {
        return in_array($this->tipo_usuario, $papeis, true);
    }

    /**
     * Status nulo conta como ativo: só a desativação explícita (INATIVO) corta o
     * acesso.
     */
    public function estaAtivo(): bool
    {
        return $this->status === null || $this->status === 'ATIVO';
    }

    /** A senha atual foi definida pela coordenação e ainda não foi trocada. */
    public function precisaTrocarSenha(): bool
    {
        return (bool) $this->senhaProvisoria;
    }

    // Cada relacionamento usa a chave estrangeira profissional definida no esquema SQL.
    public function fichasAcolhimento(): HasMany
    {
        return $this->hasMany(FichaAcolhimento::class, 'assistente_social_id');
    }

    public function anamneses(): HasMany
    {
        return $this->hasMany(Anamnese::class, 'psicologo_id');
    }

    public function evolucoes(): HasMany
    {
        return $this->hasMany(EvolucaoAcolhido::class, 'profissional_id');
    }

    public function historicosSaude(): HasMany
    {
        return $this->hasMany(HistoricoSaude::class, 'pediatra_id');
    }

    public function visitasDomiciliares(): HasMany
    {
        return $this->hasMany(VisitaDomiciliar::class, 'assistente_social_id');
    }

    public function fichasDocumentosEgresso(): HasMany
    {
        return $this->hasMany(FichaDocumentosEgresso::class, 'coordenador_id');
    }

    public function assinaturasDigitais(): HasMany
    {
        return $this->hasMany(AssinaturaDigital::class, 'usuario_id');
    }
}
