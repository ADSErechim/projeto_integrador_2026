<?php

namespace Database\Seeders;

use Database\Seeders\DomainSeeder;
use Database\Seeders\UsuariosTesteSeeder;
use Illuminate\Database\Seeder;

/** Chamado por php artisan migrate --seed. */
class DatabaseSeeder extends Seeder
{
    /** Orquestra as fixtures de domínio e as contas de teste do ambiente local. */
    public function run(): void
    {
        $this->call([
            DomainSeeder::class,
            UsuariosTesteSeeder::class,
        ]);
    }
}
