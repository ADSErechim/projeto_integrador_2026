@extends('emails.layouts.base')

@section('title', 'Mais um passo para receber seu veículo')
@section('eyebrow', 'Transferência de veículo')
@section('preheader', 'Seu código para continuar a transferência do veículo no LegadoCar.')

@section('content')
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $buyer_name }}</strong>!</p>
    <p style="margin: 0;">Recebemos sua solicitação para transferir o veículo de <strong style="color: #142e50;">{{ $owner_name }}</strong> para a sua garagem.</p>

    @include('emails.partials.vehicle')

    <p style="margin: 0;">Apresente este código ao proprietário atual para continuar a transferência no aplicativo.</p>

    @include('emails.partials.code', ['expiresMinutes' => $expires_minutes, 'codeLabel' => 'Código do comprador'])

    @include('emails.partials.note', [
        'noteTitle' => 'A confirmação é feita pelas duas partes',
        'noteText' => 'Você e o proprietário precisam validar os respectivos códigos pelo aplicativo para concluir a transferência. Compartilhe seu código apenas com o proprietário envolvido na negociação.',
    ])
@endsection
