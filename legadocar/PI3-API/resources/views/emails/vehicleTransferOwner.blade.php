@extends('emails.layouts.base')

@section('title', 'Confirme a transferência')
@section('eyebrow', 'Transferência de veículo')
@section('preheader', 'Confira os dados da solicitação de transferência do seu veículo no LegadoCar.')

@section('content')
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $owner_name }}</strong>!</p>
    <p style="margin: 0;"><strong style="color: #142e50;">{{ $buyer_name }}</strong> ({{ $buyer_email }}) solicitou a transferência do seu veículo.</p>

    @include('emails.partials.vehicle')

    <p style="margin: 0;">Se você reconhece a negociação, forneça o código abaixo ao comprador para continuar a transferência no aplicativo.</p>

    @include('emails.partials.code', ['expiresMinutes' => $expires_minutes, 'codeLabel' => 'Código do proprietário'])

    @include('emails.partials.note', [
        'noteTitle' => 'Compartilhe apenas com o comprador',
        'noteText' => 'Ao concluir a transferência, o veículo e todo o histórico de manutenções passam para a garagem do novo proprietário. Se você não reconhece a solicitação, não forneça o código.',
    ])
@endsection
