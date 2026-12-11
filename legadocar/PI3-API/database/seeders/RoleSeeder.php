<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Sempre especificando o guard 'api'
        Role::findOrCreate('admin', 'api');
        Role::findOrCreate('client', 'api');
        Role::findOrCreate('workshop', 'api');
    }
}
