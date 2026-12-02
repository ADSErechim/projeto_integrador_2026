<?php

namespace App\Models;

use App\Models\Anamnese;
use App\Models\DocumentoDigitalizado;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\HistoricoEscolar;
use App\Models\PlanoIndividualAtendimento;
use App\Models\VisitaDomiciliar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Criança ou adolescente acolhido. É o centro do domínio: todo documento
 * pertence a um acolhido, localizado nos formulários pelo CPF.
 *
 * status: ATIVO enquanto está na casa, EGRESSO depois da saída.
 */
class Acolhido extends Model
{
    // O nome capitalizado precisa ser informado porque não segue a convenção plural do Laravel.
    protected $table = 'Acolhido';

    public $timestamps = false;

    protected $fillable = ['nome', 'cpf', 'dataEntrada', 'sexo', 'status', 'endereco'];

    /**
     * Valores gravados em "sexo" e o rótulo de cada um. A coluna guarda a
     * letra; FormatoDocumento::sexo() traduz nos PDFs.
     */
    public const SEXOS = [
        'F' => 'Feminino',
        'M' => 'Masculino',
    ];

    protected function casts(): array
    {
        return ['dataEntrada' => 'date'];
    }

    // Relacionamentos um para um definidos por chaves únicas no esquema.
    public function historicoSaude(): HasOne
    {
        return $this->hasOne(HistoricoSaude::class, 'acolhido_id');
    }

    public function evolucoes(): HasMany
    {
        return $this->hasMany(EvolucaoAcolhido::class, 'acolhido_id');
    }

    public function fichaAcolhimento(): HasOne
    {
        return $this->hasOne(FichaAcolhimento::class, 'acolhido_id');
    }

    public function historicoEscolar(): HasOne
    {
        return $this->hasOne(HistoricoEscolar::class, 'acolhido_id');
    }

    public function egresso(): HasOne
    {
        return $this->hasOne(Egresso::class, 'acolhido_id');
    }

    public function anamneses(): HasMany
    {
        return $this->hasMany(Anamnese::class, 'acolhido_id');
    }

    public function acompanhamentosPsicologicos(): HasMany
    {
        return $this->hasMany(AcompanhamentoPsicologico::class, 'acolhido_id');
    }

    public function planosAtendimento(): HasMany
    {
        return $this->hasMany(PlanoIndividualAtendimento::class, 'acolhido_id');
    }

    public function responsaveis(): HasMany
    {
        return $this->hasMany(Responsavel::class, 'acolhido_id');
    }

    public function visitasDomiciliares(): HasMany
    {
        return $this->hasMany(VisitaDomiciliar::class, 'idAcolhido');
    }

    // Documentos em papel escaneados e anexados ao acervo deste acolhido.
    public function documentosDigitalizados(): HasMany
    {
        return $this->hasMany(DocumentoDigitalizado::class, 'acolhido_id');
    }
}
