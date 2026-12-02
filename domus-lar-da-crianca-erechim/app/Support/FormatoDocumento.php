<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Formatação dos valores impressos nos documentos institucionais em PDF.
 *
 * Os métodos devolvem HTML — por isso os templates os interpolam com {!! !!} —
 * e já aplicam e() a tudo que vem do banco. Nunca acrescentar aqui um retorno
 * que não passe por e(): o {!! !!} do template não escapa nada.
 *
 * O motivo de devolver HTML em vez de texto puro é a lacuna explícita. Num
 * documento institucional uma célula em branco é lida como falha de emissão,
 * então a ausência do dado é impressa como "não informado", com estilo próprio
 * (.vazio em documentos/estilo.blade.php).
 *
 * Os templates importam os métodos como closures no topo do arquivo, p. ex.
 * $texto = App\Support\FormatoDocumento::texto(...), para manter o corpo do
 * documento legível. Centralizar aqui garante que os quatro documentos tratem
 * datas, booleanos e lacunas da mesma maneira.
 */
final class FormatoDocumento
{
    /**
     * Texto livre vindo do banco. Aceita mixed porque colunas numéricas e
     * campos de formulário chegam como int, float ou string conforme o driver.
     */
    public static function texto(mixed $valor, string $ausente = 'não informado'): string
    {
        return filled($valor) ? e((string) $valor) : self::lacuna($ausente);
    }

    /**
     * Texto longo com quebras de linha preservadas (relatos, pareceres).
     */
    public static function paragrafo(mixed $valor, string $ausente = 'não informado'): string
    {
        if (! filled($valor)) {
            return self::lacuna($ausente);
        }

        $texto = (string) $valor;

        if (TextoRico::contemMarcacao($texto)) {
            return '<div class="texto-rico">'.TextoRico::sanitizar($texto).'</div>';
        }

        return nl2br(e($texto));
    }

    /** Data no formato dd/mm/aaaa. */
    public static function data(?DateTimeInterface $valor, string $ausente = 'não informada'): string
    {
        return $valor?->format('d/m/Y') ?? self::lacuna($ausente);
    }

    /** Hora no formato hh:mm. */
    public static function hora(?DateTimeInterface $valor, string $ausente = 'não informado'): string
    {
        return $valor?->format('H:i') ?? self::lacuna($ausente);
    }

    /**
     * Booleano de ficha. O null é distinto do "Não": significa que a pergunta
     * não foi respondida, e num documento oficial essa diferença importa.
     */
    public static function simNao(?bool $valor, string $ausente = 'não informado'): string
    {
        return match ($valor) {
            true => 'Sim',
            false => 'Não',
            default => self::lacuna($ausente),
        };
    }

    /**
     * Medida numérica com unidade, no padrão brasileiro (vírgula decimal).
     */
    public static function medida(mixed $valor, string $unidade, int $casas = 2, string $ausente = 'não informada'): string
    {
        if (! is_numeric($valor)) {
            return self::lacuna($ausente);
        }

        return e(number_format((float) $valor, $casas, ',', '.') . ' ' . $unidade);
    }

    /**
     * Quantidade com substantivo flexionado — "1 ano", "469 dias".
     */
    public static function quantidade(mixed $valor, string $singular, string $plural, string $ausente = 'não informada'): string
    {
        if (! is_numeric($valor)) {
            return self::lacuna($ausente);
        }

        $quantidade = (int) $valor;

        return e($quantidade . ' ' . ($quantidade === 1 ? $singular : $plural));
    }

    /**
     * Idade calculada a partir da data de nascimento, em anos ou em meses.
     *
     * A coluna "idade" guarda anos inteiros, o que faz um bebê de três meses
     * aparecer como "0 anos" num documento que vai à Vara. Calcular a partir
     * da data de nascimento resolve isso e, de quebra, mantém o documento
     * correto mesmo que a coluna tenha sido gravada com valor defasado.
     *
     * @param  DateTimeInterface|null  $referencia  Data em que a idade é
     *                                              aferida; por padrão, hoje.
     */
    public static function idade(?DateTimeInterface $nascimento, ?DateTimeInterface $referencia = null, string $ausente = 'não informada'): string
    {
        if ($nascimento === null) {
            return self::lacuna($ausente);
        }

        $intervalo = ($referencia ?? new \DateTimeImmutable())->diff($nascimento);

        if ($intervalo->y >= 1) {
            return self::quantidade($intervalo->y, 'ano', 'anos');
        }

        if ($intervalo->m < 1) {
            return 'menos de 1 mês';
        }

        return self::quantidade($intervalo->m, 'mês', 'meses');
    }

    /**
     * Rótulo de enum gravado em caixa alta com underscore ("SERVICO_SOCIAL").
     * O banco guarda a constante; o documento imprime a forma legível.
     */
    public static function enum(mixed $valor, string $ausente = 'não informado'): string
    {
        if (! filled($valor)) {
            return self::lacuna($ausente);
        }

        $palavras = explode(' ', mb_strtolower(str_replace('_', ' ', (string) $valor)));

        // Preposições permanecem em minúscula: "Plano Individual de Atendimento".
        $capitalizadas = array_map(
            static fn (string $palavra, int $posicao): string => $posicao > 0 && in_array($palavra, ['de', 'da', 'do', 'das', 'dos', 'e'], true)
                ? $palavra
                : mb_convert_case($palavra, MB_CASE_TITLE),
            $palavras,
            array_keys($palavras),
        );

        return e(implode(' ', $capitalizadas));
    }

    /**
     * Sexo gravado como inicial no cadastro do acolhido.
     */
    public static function sexo(?string $valor, string $ausente = 'não informado'): string
    {
        return match (mb_strtoupper(trim((string) $valor))) {
            'M', 'MASCULINO' => 'Masculino',
            'F', 'FEMININO' => 'Feminino',
            '' => self::lacuna($ausente),
            default => e((string) $valor),
        };
    }

    /**
     * Marca a ausência do dado. Público porque alguns templates precisam
     * sinalizar a lacuna de um bloco inteiro, não de um campo isolado.
     */
    public static function lacuna(string $rotulo = 'não informado'): string
    {
        return '<span class="vazio">' . e($rotulo) . '</span>';
    }
}
