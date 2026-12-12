<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Uma conta de teste por papel, com a senha comum Domus@123 (ver README).
 * Pode ser rodado de novo sem duplicar contas.
 */
class UsuariosTesteSeeder extends Seeder
{
    /**
     * Esta senha compartilhada existe somente para desenvolvimento local.
     */
    private const SENHA_TESTE = 'Domus@123';

    /**
     * Cria uma conta ativa para cada papel utilizado pela aplicação.
     * updateOrCreate permite executar este Seeder mais de uma vez.
     */
    public function run(): void
    {
        // Nunca crie contas previsíveis de teste em um banco de produção.
        if (app()->environment('production')) {
            $this->command?->warn('Usuários de teste não foram criados em produção.');
            return;
        }

        // Estes CPFs são válidos para testes e ficam armazenados sem pontuação.
        $usuarios = [
            [
                'nome' => 'Coordenador de Teste',
                'cpf' => '52998224725',
                'email' => 'coordenador.teste@domus.local',
                'tipo_usuario' => User::PAPEL_COORDENADOR,
            ],
            [
                'nome' => 'Assistente Social de Teste',
                'cpf' => '11144477735',
                'email' => 'assistente.teste@domus.local',
                'tipo_usuario' => User::PAPEL_ASSISTENTE_SOCIAL,
            ],
            [
                'nome' => 'Psicologo de Teste',
                'cpf' => '12345678909',
                'email' => 'psicologo.teste@domus.local',
                'tipo_usuario' => User::PAPEL_PSICOLOGO,
            ],
            [
                'nome' => 'Medico de Teste',
                'cpf' => '98765432100',
                'email' => 'medico.teste@domus.local',
                'tipo_usuario' => User::PAPEL_MEDICO,
            ],
        ];

        foreach ($usuarios as $dadosUsuario) {
            // O modelo aplica hash automaticamente ao campo senha.
            User::query()->updateOrCreate(
                ['cpf' => $dadosUsuario['cpf']],
                [
                    'nome' => $dadosUsuario['nome'],
                    'email' => $dadosUsuario['email'],
                    'senha' => self::SENHA_TESTE,
                    'status' => 'ATIVO',
                    'tipo_usuario' => $dadosUsuario['tipo_usuario'],
                ],
            );

            $this->command?->line(sprintf(
                '%s | CPF: %s | Senha: %s',
                $dadosUsuario['tipo_usuario'],
                $dadosUsuario['cpf'],
                self::SENHA_TESTE,
            ));
        }
    }
}
