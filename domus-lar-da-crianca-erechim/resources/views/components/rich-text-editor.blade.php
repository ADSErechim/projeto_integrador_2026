@props([
    'id',
    'name',
    'value' => '',
    'rows' => 4,
    'required' => false,
    'minText' => null,
    'maxText' => null,
    'placeholder' => '',
    'wrapperClass' => '',
    'help' => 'A formatação aplicada será mantida no documento impresso.',
])

<div class="rich-text-field {{ $wrapperClass }}">
    <div
        id="{{ $id }}"
        class="rich-text-editor"
        data-rich-text-editor
        data-rich-text-rows="{{ $rows }}"
        data-placeholder="{{ $placeholder }}"
    ></div>
    <textarea
        id="{{ $id }}-source"
        name="{{ $name }}"
        class="form-control rich-text-source-fallback"
        rows="{{ $rows }}"
        data-rich-text-source
        @if ($required) data-rich-text-required @endif
        @if ($minText !== null) data-min-texto="{{ $minText }}" @endif
        @if ($maxText !== null) data-max-texto="{{ $maxText }}" @endif
        data-rich-text-initial="{{ \App\Support\TextoRico::paraEdicao($value) }}"
    >{{ \App\Support\TextoRico::textoPlano($value) }}</textarea>
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
