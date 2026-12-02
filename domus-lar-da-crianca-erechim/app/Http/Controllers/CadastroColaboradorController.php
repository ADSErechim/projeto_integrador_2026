<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditRecorder;
use App\Support\Cpf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cadastro, ativação e redefinição de senha de colaboradores, exclusivo da
 * coordenação (rota com role:COORDENADOR e UserPolicy).
 */
class CadastroColaboradorController extends Controller
{
    /** Formulário de cadastro, com a equipe já cadastrada ao lado. */
    public function create(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('cadastro_funcao', ['colaboradores' => $this->colaboradores()]);
    }

    /**
     * Ativa ou desativa um colaborador.
     *
     * Não existe exclusão de propósito: o usuário é referenciado como autor
     * em fichas, visitas, egressos, acompanhamentos psicológicos e nos dois
     * acervos de documentos. Apagá-lo removeria o registro de quem produziu
     * cada peça de um acervo com guarda de vinte anos. Desativar suspende o
     * acesso e preserva a autoria.
     */
    public function alternarStatus(User $colaborador): RedirectResponse
    {
        Gate::authorize('alterarStatus', $colaborador);

        $ativando = ! $colaborador->estaAtivo();

        // A alteração é registrada na trilha de auditoria pelo AuditObserver,
        // que observa o modelo User.
        $colaborador->update([
            'status' => $ativando ? 'ATIVO' : 'INATIVO',
            'dataAtualizado' => Carbon::today(),
        ]);

        // A frase é construída sobre "o acesso", e não sobre a pessoa: o
        // cadastro não guarda gênero, e "fulana foi desativado" apareceria na
        // tela para metade da equipe.
        return redirect()->route('cadastro-funcao')->with('status', sprintf(
            'O acesso de %s foi %s.',
            $colaborador->nome,
            $ativando ? 'reativado' : 'desativado',
        ));
    }

    /**
     * Define uma senha provisória para o colaborador que esqueceu a sua.
     *
     * Substitui a recuperação por e-mail, que o sistema não tem: a coordenação
     * entrega a senha provisória pessoalmente, e o colaborador é obrigado a
     * trocá-la no próximo acesso. A própria senha a coordenação troca pelo
     * menu do usuário, como qualquer um (ver UserPolicy::redefinirSenha()).
     */
    public function redefinirSenha(Request $request, User $colaborador, AuditRecorder $auditoria): RedirectResponse
    {
        Gate::authorize('redefinirSenha', $colaborador);

        $dados = $request->validateWithBag('redefinicao', [
            'senha_provisoria' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $colaborador->update([
            'senha' => $dados['senha_provisoria'],
            'senhaProvisoria' => true,
            'dataAtualizado' => Carbon::today(),
        ]);

        // Evento próprio: o filtro de privacidade descarta toda chave com
        // "senha", e a trilha precisa mostrar quem redefiniu a senha de quem.
        $auditoria->recordExternalChange(
            subjectType: User::class,
            subjectId: $colaborador->id,
            event: 'senha_redefinida',
            newValues: ['colaborador' => $colaborador->nome],
            userId: $request->user()->id,
            category: 'usuario',
        );

        return redirect()->route('cadastro-funcao')->with('status', sprintf(
            'A senha de %s foi redefinida. Entregue a senha provisória pessoalmente: a troca será exigida no próximo acesso.',
            $colaborador->nome,
        ));
    }

    /**
     * Equipe cadastrada, com os inativos ao final.
     *
     * Os inativos permanecem na lista porque é por ela que se reativa alguém
     * — e porque sumir com o nome esconderia da coordenação que a conta
     * existe e continua vinculada a documentos.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function colaboradores()
    {
        return User::query()
            ->orderByRaw("CASE WHEN status IS NULL OR status = 'ATIVO' THEN 0 ELSE 1 END")
            ->orderBy('nome')
            ->get(['id', 'nome', 'cpf', 'tipo_usuario', 'status']);
    }

    /**
     * Cadastra um colaborador ativo com senha provisória.
     *
     * As funções oferecidas são assistente social, psicólogo e médico. O CPF é o
     * login, então precisa ser válido e único.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'sobrenome' => ['required', 'string', 'max:255'],
            'cpf' => ['required', 'string'],
            'telefone' => ['required', 'string', 'max:20'],
            'funcao' => ['required', 'in:ASSISTENTE_SOCIAL,PSICOLOGO,MEDICO'],
            'senha_provisoria' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'funcao.in' => 'Selecione uma função válida.',
        ]);

        $cpf = Cpf::normalizar($dados['cpf']);
        if (! Cpf::ehValido($cpf)) {
            // Não repõe a senha provisória na sessão quando o formulário retorna com erro.
            return back()->withErrors(['cpf' => 'Informe um CPF válido.'])->withInput($request->except('senha_provisoria'));
        }

        if (User::query()->where('cpf', $cpf)->exists()) {
            return back()->withErrors(['cpf' => 'Este CPF já está cadastrado.'])->withInput($request->except('senha_provisoria'));
        }

        User::query()->create([
            'nome' => trim($dados['nome'].' '.$dados['sobrenome']),
            'cpf' => $cpf,
            'telefone' => preg_replace('/\D/', '', $dados['telefone']),
            'senha' => $dados['senha_provisoria'],
            // A coordenação conhece esta senha: o colaborador troca no primeiro acesso.
            'senhaProvisoria' => true,
            'tipo_usuario' => $dados['funcao'],
            'status' => 'ATIVO',
            'dataCadastro' => Carbon::today(),
            'dataAtualizado' => Carbon::today(),
        ]);

        return redirect()->route('cadastro-funcao')->with('status', 'Colaborador cadastrado com sucesso.');
    }
}
