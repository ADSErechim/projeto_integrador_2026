<?php

use App\Models\User;

return [

    // Guard e redefinição de senha padrão.
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => null,
    ],

    // Guards de autenticação: a sessão web usa o provider "users".
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    // Como os usuários são carregados: Eloquent sobre o modelo User (tabela "Usuario").
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    // Redefinição de senha por token (não usada pelo sistema hoje).
    'passwords' => [],

    // Segundos até a confirmação de senha expirar.
    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
