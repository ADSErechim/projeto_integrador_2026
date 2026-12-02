<?php

namespace App\Policies;

use App\Models\DocumentoDigitalizado;
use App\Models\User;
use App\Policies\Concerns\ChecksUserType;
use App\Services\CatalogoDocumentos;
use Illuminate\Support\Facades\Gate;

/**
 * Autorização dos documentos digitalizados.
 *
 * O envio é trabalho operacional de digitalização e fica aberto a qualquer
 * usuário ativo; a leitura é que é restrita, e segue a tag do documento.
 *
 * Quando o escaneado está vinculado a um registro do sistema, a decisão é
 * DELEGADA à Policy desse registro. É o que impede que a via assinada de um
 * relatório da equipe social fique visível para outra área só por ter sido
 * digitalizada — o PDF emitido e o escaneado do mesmo registro precisam ter
 * exatamente o mesmo alcance.
 */
class DocumentoDigitalizadoPolicy
{
    use ChecksUserType;

    public function __construct(private readonly CatalogoDocumentos $catalogo)
    {
    }

    /** A lista de envios fica aberta a usuários ativos; cada item passa por view(). */
    public function viewAny(User $user): bool
    {
        return $this->isActive($user);
    }

    /**
     * Coordenação lê tudo. Escaneado vinculado segue a Policy do registro;
     * sem vínculo, segue a regra do tipo (permitePorTipo).
     */
    public function view(User $user, DocumentoDigitalizado $documento): bool
    {
        if (! $this->isActive($user)) {
            return false;
        }

        if ($this->canViewEverything($user)) {
            return true;
        }

        if ($documento->vinculado()) {
            return $this->permitePorRegistro($user, $documento);
        }

        return $this->permitePorTipo($user, $documento->tipo);
    }

    /**
     * Qualquer usuário ativo digitaliza.
     *
     * A alternativa — espelhar quem cria cada tipo — travaria a implantação,
     * em que uma única pessoa costuma passar o acervo inteiro pelo scanner.
     * O risco é baixo porque o envio não substitui nem apaga nada: só
     * acrescenta um arquivo ao acervo, e toda operação fica auditada.
     */
    public function create(User $user): bool
    {
        return $this->isActive($user);
    }

    /**
     * Remoção restrita à coordenação.
     *
     * Um escaneado é via de documento oficial; deixar qualquer usuário apagar
     * abriria caminho para perda silenciosa de acervo que já não existe mais
     * em papel.
     */
    public function delete(User $user, DocumentoDigitalizado $documento): bool
    {
        return $this->canViewEverything($user);
    }

    /**
     * Delega à Policy do registro de origem.
     *
     * O registro pode ter sido removido depois do upload; nesse caso cai na
     * regra do tipo, que é mais restritiva do que liberar.
     */
    private function permitePorRegistro(User $user, DocumentoDigitalizado $documento): bool
    {
        $registro = $this->catalogo->registros($documento->tipo, (int) $documento->registro_id)->first();

        if ($registro === null) {
            return $this->permitePorTipo($user, $documento->tipo);
        }

        return Gate::forUser($user)->allows('view', $registro);
    }

    /**
     * Regra para escaneado sem registro de origem — o acervo de papel
     * anterior ao sistema.
     */
    private function permitePorTipo(User $user, ?string $tipo): bool
    {
        return match ($tipo) {
            'visita', 'egresso' => $this->isSocialWorker($user),

            // Mesmo alcance de FichaAcolhimentoPolicy::view(): o psicólogo lê a
            // ficha, então lê também a via em papel dela.
            'acolhimento' => $this->isSocialWorker($user) || $this->isPsychologist($user),

            // Sigilo profissional, como AcompanhamentoPsicologicoPolicy: a
            // equipe social não lê.
            'acompanhamento_psicologico' => $this->isPsychologist($user),

            // Tipos sem formulário no sistema. Os dois primeiros têm área
            // clínica definida pelo próprio documento; os três seguintes são
            // peças de acompanhamento do caso, sem área correspondente entre
            // os papéis existentes — o histórico escolar é de pedagogia, que
            // o sistema não modela, e a evolução varia de área a cada
            // registro. Ficam com a equipe social, que conduz o
            // acompanhamento; a coordenação já enxerga tudo em view().
            'anamnese' => $this->isPsychologist($user),
            'historico_escolar', 'evolucao', 'plano_atendimento' => $this->isSocialWorker($user),

            // Saúde física. A instituição está sem médico no momento, então
            // na prática só a coordenação enxerga estes documentos até que
            // um profissional da área seja contratado — o papel é mantido
            // justamente para esse retorno.
            'historico_saude', 'receita_medica', 'carteira_vacinacao' => $this->isMedicalProfessional($user),

            // Documentos civis do acolhido. Acompanham o caso e são
            // manuseados por quem conduz a entrada e a saída do acolhido.
            'certidao_nascimento', 'identidade' => $this->isSocialWorker($user),

            default => false,
        };
    }
}
