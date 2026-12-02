<?php

namespace App\Models;

use App\Models\FichaDocumentosEgresso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Saída do acolhido da instituição. Um por acolhido, com a ficha dos
 * documentos entregues (FichaDocumentosEgresso).
 */
class Egresso extends Model
{
    protected $table = 'Egresso';

    public $timestamps = false;

    protected $fillable = ['dataEgresso', 'motivoSaida', 'numeroOficialJudicial', 'tempoPermanenciaDias', 'acolhido_id', 'assistente_social_id'];

    /**
     * Motivos de saída oferecidos no formulário.
     *
     * Lista fechada para que o motivo possa ser contado: quantas crianças
     * voltaram à família, quantas foram adotadas. Segue as categorias usuais
     * de saída do acolhimento institucional. Egressos anteriores à lista
     * mantêm o texto livre gravado.
     */
    public const MOTIVOS_SAIDA = [
        'Reintegração à família de origem',
        'Colocação em família extensa',
        'Adoção',
        'Guarda ou tutela por terceiros',
        'Maioridade civil',
        'Transferência para outro serviço de acolhimento',
        'Evasão',
        'Óbito',
        'Outro motivo',
    ];

    protected function casts(): array
    {
        return [
            'dataEgresso' => 'date',
            'tempoPermanenciaDias' => 'integer',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function fichaDocumentos(): HasOne
    {
        return $this->hasOne(FichaDocumentosEgresso::class, 'egresso_id');
    }

    /**
     * Usuário (assistente social) que registrou este egresso no sistema.
     */
    public function assistenteSocial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistente_social_id');
    }
}
