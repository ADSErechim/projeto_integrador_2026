<?php

use Illuminate\Support\Str;

return [

    // Onde as sessões são guardadas.
    'driver' => env('SESSION_DRIVER', 'file'),

    // Minutos de inatividade até a sessão expirar.
    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    // Criptografia dos dados de sessão.
    'encrypt' => env('SESSION_ENCRYPT', false),

    // Pasta das sessões quando o driver é "file".
    'files' => storage_path('framework/sessions'),

    // Conexão das sessões quando o driver é "database".
    'connection' => env('SESSION_CONNECTION'),

    // Tabela das sessões quando o driver é "database".
    'table' => env('SESSION_TABLE', 'sessions'),

    // Armazenamento das sessões quando o driver usa cache.
    'store' => env('SESSION_STORE'),

    // Chance de limpar sessões expiradas a cada requisição.
    'lottery' => [2, 100],

    // Nome do cookie de sessão.
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    // Caminho em que o cookie de sessão vale.
    'path' => env('SESSION_PATH', '/'),

    // Domínio do cookie de sessão.
    'domain' => env('SESSION_DOMAIN'),

    // Cookie só enviado por HTTPS.
    'secure' => env('SESSION_SECURE_COOKIE'),

    // Cookie inacessível ao JavaScript.
    'http_only' => env('SESSION_HTTP_ONLY', true),

    // Comportamento do cookie em requisições entre sites.
    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    // Cookie particionado por site de nível superior.
    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

    // Estratégia de serialização dos dados de sessão.
    'serialization' => 'json',

];
