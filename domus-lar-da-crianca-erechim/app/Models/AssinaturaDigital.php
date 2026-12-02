<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Assinatura digital de uma ficha de acolhimento. Modelada no esquema, ainda
 * sem fluxo no sistema: os documentos hoje são assinados à caneta na via
 * impressa.
 */
class AssinaturaDigital extends Model
{
    protected $table = 'AssinaturaDigital';

    public $timestamps = false;

    protected $fillable = ['dataHoraAssinatura', 'hashValida', 'statusAssinatura', 'ficha_acolhimento_id', 'usuario_id'];

    protected function casts(): array
    {
        return [
            'dataHoraAssinatura' => 'datetime',
            'statusAssinatura' => 'boolean',
        ];
    }

    public function fichaAcolhimento(): BelongsTo
    {
        return $this->belongsTo(FichaAcolhimento::class, 'ficha_acolhimento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
