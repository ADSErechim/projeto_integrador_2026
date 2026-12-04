<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Garante que a role 'admin' exista no guard 'api'
        $adminRole = Role::findOrCreate('admin', 'api');

        // Cria o usuário apenas se o e-mail não existir
        $admin = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL')],
            [
                'name'              => 'Administrador',
                'document_type'     => 'CPF',
                'document'          => '00000000000',
                'password'          => env('ADMIN_PASSWORD'),
                'terms_accepted_at' => now(),
            ]
        );

        // Atribui a role de admin (syncRoles evita duplicação de vínculo)
        $admin->syncRoles([$adminRole]);
    }
}
