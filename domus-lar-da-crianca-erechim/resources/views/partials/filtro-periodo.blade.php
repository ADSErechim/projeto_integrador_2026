{{-- Filtro de período das telas de busca e exportação.

     Dois campos opcionais em vez de um seletor de modo: só "De" busca o que
     veio depois de uma data, só "Até" o que veio antes, e os dois juntos o
     que ficou entre elas. As pontas são inclusivas.

     Documento sem data continua aparecendo sob qualquer período — ver
     ConsultaDocumentos::dentroDoPeriodo(). --}}
<div class="col-md-4 col-xl-2">
    <label class="form-label fw-medium small" for="filtro-data-inicio">De</label>
    <input type="date" class="form-control" id="filtro-data-inicio" name="data_inicio" value="{{ request('data_inicio') }}" aria-describedby="filtro-periodo-ajuda">
</div>
<div class="col-md-4 col-xl-2">
    <label class="form-label fw-medium small" for="filtro-data-fim">Até</label>
    <input type="date" class="form-control" id="filtro-data-fim" name="data_fim" value="{{ request('data_fim') }}" aria-describedby="filtro-periodo-ajuda">
</div>
