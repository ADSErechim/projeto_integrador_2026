<?php

return [

    // Disco de arquivos padrão.
    'default' => env('FILESYSTEM_DISK', 'local'),

    // Discos de arquivos.
    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        /*
        | Acervo dos documentos institucionais em PDF.
        |
        | Disco próprio, e deliberadamente fora de app/public: os arquivos
        | contêm dados pessoais de crianças e adolescentes e NUNCA podem ser
        | alcançáveis por URL direta. O acesso passa sempre pelo controller de
        | download, que aplica a Policy do registro de origem antes de servir
        | qualquer byte.
        |
        | 'throw' => true porque, ao contrário de um upload opcional, uma
        | falha de escrita aqui precisa interromper a emissão em vez de
        | registrar no banco um arquivo que não existe.
        */
        'documentos' => [
            'driver' => 'local',
            'root' => storage_path('app/documentos'),
            'serve' => false,
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        /*
        | Acervo dos documentos digitalizados (papel escaneado pela equipe).
        |
        | Disco SEPARADO do acervo de emitidos, por dois motivos concretos:
        |
        | 1. documentos:limpar-orfaos varre o disco de emitidos inteiro e
        |    apaga todo arquivo que não esteja em DocumentoGerado.caminho. Um
        |    escaneado convivendo lá seria removido na primeira execução.
        | 2. Os escaneados são o volume que mais cresce e o mais incerto na
        |    negociação de espaço com a instituição. Disco próprio permite
        |    apontá-los para outro ponto de montagem mexendo só no .env.
        |
        | Mesmas garantias de privacidade do acervo emitido: fora de
        | app/public, nunca alcançável por URL direta, acesso só pelo
        | controller que aplica a Policy.
        */
        'digitalizados' => [
            'driver' => 'local',
            'root' => storage_path('app/digitalizados'),
            'serve' => false,
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    // Links simbólicos criados por php artisan storage:link.
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
