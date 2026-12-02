<?php

use App\Http\Middleware\GarantirPapelUsuario;
use App\Http\Middleware\GarantirSenhaDefinida;
use App\Http\Middleware\GarantirUsuarioAtivo;
use App\Http\Middleware\RegistrarAuditoriaRequisicao;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Registra o resultado das requisições sem incluir corpos ou parâmetros enviados.
        $middleware->append(RegistrarAuditoriaRequisicao::class);
        $middleware->alias([
            'active' => GarantirUsuarioAtivo::class,
            'role' => GarantirPapelUsuario::class,
            'senha.definida' => GarantirSenhaDefinida::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Quando a validação falha, o Laravel guarda o que foi digitado na
        // sessão para repreencher o formulário. Senhas nunca vão para lá.
        $exceptions->dontFlash(['senha_provisoria', 'senha_atual', 'nova_senha', 'nova_senha_confirmation']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
