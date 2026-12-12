<?php

namespace App\Models;

use App\Models\AssinaturaDigital;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Ficha de acolhimento: os dados da chegada da criança, preenchidos uma vez
 * por acolhido. Só o autor (assistente_social_id) edita.
 */
class FichaAcolhimento extends Model
{
    protected $table = 'FichaAcolhimento';

    public $timestamps = false;

    protected $fillable = ['dataAcolhimento', 'servidorResponsavel', 'dataNascimento', 'escola', 'idade', 'tatuagem', 'religiao', 'cor', 'piercing', 'cicatriz', 'vestimenta', 'contatosMundoExterno', 'motivoAcolhimento', 'numeroProcessoJudicial', 'orgaoOrigem', 'acolhido_id', 'assistente_social_id',
        // Situação jurídica e condições físicas na chegada.
        'situacaoJuridica', 'peso', 'altura', 'condicoesAcolhimento',
        // Detalhes da entrada e documentação entregue. Fichas gravadas antes
        // da migration 2026_11_27_000001 têm estas colunas vazias.
        'horarioAcolhimento', 'encaminhadoPorNome', 'encaminhadoPorCargo', 'servidorCargo', 'responsavelEntrada', 'documentosEntregues'];

    /**
     * Órgão que encaminhou o acolhimento: valor gravado => rótulo exibido.
     * O valor gravado é curto e não deve mudar, porque já há fichas com ele;
     * o rótulo é o que tela e relatórios mostram.
     */
    public const ORGAOS_ORIGEM = [
        'Conselho Tutelar' => 'Conselho Tutelar',
        'Juizado' => 'Juizado da Infância e Juventude',
        'CRAS' => 'CRAS / CREAS',
        'Outro' => 'Outro',
    ];

    /**
     * Itens da aba "Documentação e Contas Entregues", na ordem da tela.
     *
     * A chave é o que vai gravado em documentosEntregues e o nome do campo no
     * formulário (documentos[chave][entregue|observacao]); o valor é o rótulo
     * impresso. Mudar uma chave orfana o que já foi gravado com ela.
     */
    public const DOCUMENTOS_ENTREGUES = [
        'certidao_nascimento' => 'Certidão de Nascimento',
        'rg' => 'Carteira de Identidade (RG)',
        'cpf' => 'CPF',
        'cartao_sus' => 'Cartão SUS',
        'cartao_vacina' => 'Cartão de Vacina',
        'bolsa_familia' => 'Cartão Bolsa Família',
        'ctps' => 'CTPS (Carteira de Trabalho)',
        'titulo_eleitor' => 'Título de Eleitor',
        'certidao_casamento' => 'Certidão de Casamento',
        'outros' => 'Contas, Redes e Outros',
    ];

    /**
     * Religião em lista fechada, nos agrupamentos usados pelo IBGE.
     *
     * "Não sabe informar" existe porque a ficha é preenchida na chegada, e
     * muitas vezes a criança pequena ou quem a traz não sabe responder.
     * Fichas anteriores à lista mantêm o texto livre gravado.
     */
    public const RELIGIOES = [
        'Católica',
        'Evangélica',
        'Espírita',
        'Umbanda ou Candomblé',
        'Outra religião',
        'Sem religião',
        'Não sabe informar',
    ];

    protected function casts(): array
    {
        return [
            'dataAcolhimento' => 'date',
            'dataNascimento' => 'date',
            'idade' => 'integer',
            'peso' => 'float',
            'altura' => 'float',
            'tatuagem' => 'boolean',
            'piercing' => 'boolean',
            'cicatriz' => 'boolean',
            'documentosEntregues' => 'array',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function assistenteSocial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistente_social_id');
    }

    public function assinaturas(): HasMany
    {
        return $this->hasMany(AssinaturaDigital::class, 'ficha_acolhimento_id');
    }
}
