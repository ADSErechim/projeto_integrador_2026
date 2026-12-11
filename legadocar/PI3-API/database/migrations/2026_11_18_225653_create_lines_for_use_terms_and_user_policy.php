<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')->insert([
            [
                'group'        => 'legal',
                'key'          => 'terms_of_use',
                'display_name' => 'Termos de Uso',
                'description'  => 'Texto legal dos termos de uso da plataforma',
                'value'        => '<p>Insira aqui os termos de uso do seu sistema...</p>',
                'type'         => 'rich-text',
                'options'      => null,
                'is_public'    => 1,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'group'        => 'legal',
                'key'          => 'privacy_policy',
                'display_name' => 'Política de Privacidade',
                'description'  => 'Texto legal da política de privacidade (LGPD)',
                'value'        => '<p>Insira aqui a política de privacidade do seu sistema...</p>',
                'type'         => 'rich-text',
                'options'      => null,
                'is_public'    => 1,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['terms_of_use', 'privacy_policy'])->delete();
    }
};
