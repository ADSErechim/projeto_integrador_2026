{{-- Erros de validação do último envio.

     Mostra todos, e não só o primeiro: nos formulários em abas, ver um erro
     por vez obrigaria a enviar de novo para descobrir o próximo, que muitas
     vezes está em outra aba. Incluir dentro de um @if ($errors->any()). --}}
<div class="alert alert-danger" role="alert">
    @if (count($errors->all()) === 1)
        {{ $errors->first() }}
    @else
        <p class="fw-medium mb-2">Corrija os campos abaixo antes de salvar:</p>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    @endif
</div>
