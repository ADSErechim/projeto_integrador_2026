<?php

namespace App\Http\Controllers;

use App\Models\Acolhido;
use App\Support\Cpf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Localiza um acolhido a partir do CPF, para os formulários confirmarem o
 * nome sem nunca exibir a lista de crianças acolhidas.
 *
 * Esta é a razão de o endpoint existir: um <select> com todos os acolhidos
 * entrega o rol inteiro da casa a qualquer usuário que abra o formulário —
 * nomes de crianças em acolhimento institucional, protegidos pelo art. 143 do
 * ECA. Com a consulta por CPF, só age sobre os registros de uma criança quem
 * já tem o dado dela em mãos.
 *
 * Fica fora dos grupos de papel de propósito: assistente social, psicólogo,
 * médico e coordenação preenchem formulários diferentes e todos precisam
 * confirmar o nome. A resposta devolve apenas o nome, nunca o identificador
 * nem qualquer outro campo do cadastro.
 */
class ConsultaAcolhidoController extends Controller
{
    /**
     * Devolve só o nome do acolhido do CPF informado, em JSON.
     *
     * Respostas: 200 com {nome}, 404 se não há acolhido com o CPF, 422 se o CPF é
     * inválido.
     */
    public function localizar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'cpf' => ['required', 'string', 'max:14'],
        ]);

        $cpf = Cpf::normalizar($dados['cpf']);

        if (! Cpf::ehValido($cpf)) {
            return response()->json(['message' => 'Informe um CPF válido.'], 422);
        }

        // A comparação é feita em PHP porque a coluna guarda o CPF com
        // pontuação em registros antigos e sem pontuação nos novos.
        $acolhido = Acolhido::query()
            ->get(['id', 'nome', 'cpf'])
            ->first(static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === $cpf);

        if ($acolhido === null) {
            return response()->json(['message' => 'Acolhido não encontrado.'], 404);
        }

        return response()->json(['nome' => $acolhido->nome]);
    }
}
