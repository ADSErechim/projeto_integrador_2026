<?php

return [

    // Nome da aplicação, usado em notificações e na interface.
    'name' => env('APP_NAME', 'Domus'),

    // Ambiente em execução (local, production...), definido no .env.
    'env' => env('APP_ENV', 'production'),

    // Modo de depuração: mostra o erro detalhado. Desligar em produção.
    'debug' => (bool) env('APP_DEBUG', false),

    // URL base, usada pelo terminal para gerar links.
    'url' => env('APP_URL', 'http://localhost'),

    // Fuso horário da aplicação.
    'timezone' => 'UTC',

    // Idioma padrão (pt_BR traduz as mensagens de validação) e idioma reserva.
    'locale' => env('APP_LOCALE', 'pt_BR'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'pt_BR'),

    // Chave de criptografia (gerada por php artisan key:generate).
    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    // Onde o modo de manutenção guarda seu estado.
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
