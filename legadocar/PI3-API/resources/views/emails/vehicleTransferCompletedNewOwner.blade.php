@extends('emails.layouts.base')

@section('title', 'Seu veículo chegou à garagem')
@section('eyebrow', 'Transferência concluída')
@section('preheader', 'O veículo já está na sua garagem, com o histórico de manutenções preservado.')

@section('content')
    <p style="margin: 0 0 20px;"><span style="display: inline-block; padding: 5px 10px; border-radius: 6px; background-color: #e9f7ef; font-size: 12px; line-height: 18px; font-weight: 700; color: #12663b;">Disponível na sua conta</span></p>
    <p style="margin: 0 0 16px;">Parabéns, <strong style="color: #142e50;">{{ $user_name }}</strong>!</p>
    <p style="margin: 0;">A transferência foi concluída e o veículo já está disponível na sua garagem.</p>

    @include('emails.partials.vehicle')

    <p style="margin: 0;">Você já pode consultar as manutenções anteriores, acompanhar a quilometragem e registrar os próximos cuidados com seu carro pelo aplicativo.</p>

    @include('emails.partials.note', [
        'noteTitle' => 'A história do veículo continua com você',
        'noteText' => 'O histórico de manutenções e registros foi preservado na transferência.',
    ])
@endsection
