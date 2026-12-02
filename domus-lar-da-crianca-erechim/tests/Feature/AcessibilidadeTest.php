<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Menu de acessibilidade e marcações que o acompanham.
 *
 * O comportamento (aplicar fonte e contraste, salvar no navegador) é
 * JavaScript e foi verificado no navegador; aqui fica travado o que o
 * servidor entrega: botão, menu e script inicial em todas as telas.
 */
class AcessibilidadeTest extends TestCase
{
    /** @return array<string, array{0: string, 1: ?string}> */
    public static function telas(): array
    {
        return [
            'início' => ['home', User::PAPEL_COORDENADOR],
            'ficha' => ['acolhimento', User::PAPEL_COORDENADOR],
            // Telas que abrem sem consultar o banco; o partial é o mesmo nas
            // demais, que a auditoria no navegador cobriu.
            'busca' => ['buscar-documento', User::PAPEL_COORDENADOR],
            'visita' => ['visita', User::PAPEL_ASSISTENTE_SOCIAL],
            'acompanhamento' => ['acompanhamento-psicologico', User::PAPEL_PSICOLOGO],
            'login' => ['login', null],
        ];
    }

    #[DataProvider('telas')]
    public function test_toda_tela_tem_o_menu_e_aplica_a_preferencia_antes_da_pintura(string $rota, ?string $papel): void
    {
        if ($papel !== null) {
            $this->actingAs($this->usuario($papel));
        }

        $html = $this->get(route($rota))->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-target="#modalAcessibilidade"', $html);
        $this->assertStringContainsString('id="modalAcessibilidade"', $html);
        $this->assertStringContainsString('aria-labelledby="modalAcessibilidadeTitulo"', $html);

        // O script inicial precisa vir no <head>, antes do CSS da aplicação:
        // depois dele, a página pintaria no padrão e só então mudaria.
        $head = strstr($html, '</head>', true);
        $this->assertStringContainsString("localStorage.getItem('domus.acessibilidade')", $head);
        $this->assertLessThan(
            strpos($head, 'build/assets') ?: PHP_INT_MAX,
            strpos($head, 'domus.acessibilidade'),
        );
    }

    public function test_menu_oferece_quatro_tamanhos_e_alto_contraste(): void
    {
        $html = $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))->get(route('home'))->getContent();

        foreach (['padrao', 'grande', 'maior', 'maxima'] as $tamanho) {
            $this->assertStringContainsString('id="acessibilidade-fonte-'.$tamanho.'"', $html);
        }
        $this->assertStringContainsString('id="acessibilidade-contraste"', $html);
        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('data-acessibilidade-restaurar', $html);
    }

    public function test_telas_sem_cabecalho_usam_o_botao_flutuante(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('acessibilidade-flutuante', false);
    }

    public function test_botao_do_menu_lateral_tem_nome_acessivel(): void
    {
        // Só tinha o ícone; leitor de tela anunciava apenas "botão".
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('buscar-documento'))
            ->assertSee('aria-label="Mostrar ou ocultar o menu"', false)
            ->assertSee('class="collapse collapse-horizontal show', false);
    }

    private function usuario(string $papel): User
    {
        $usuario = new User(['nome' => 'Usuário '.$papel, 'status' => 'ATIVO', 'tipo_usuario' => $papel]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }
}
