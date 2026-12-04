@extends('emails.layouts.base')

@section('title', 'Transferência concluída')
@section('eyebrow', 'Sua garagem atualizada')
@section('preheader', 'A transferência foi concluída e o histórico do veículo foi preservado.')

@section('content')
    <p style="margin: 0 0 20px;"><span style="display: inline-block; padding: 5px 10px; border-radius: 6px; background-color: #e9f7ef; font-size: 12px; line-height: 18px; font-weight: 700; color: #12663b;">Concluída com sucesso</span></p>
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $user_name }}</strong>!</p>
    <p style="margin: 0;">O veículo foi transferido para <strong style="color: #142e50;">{{ $new_owner }}</strong> e não faz mais parte da sua garagem ativa.</p>

    @include('emails.partials.vehicle')

    <p style="margin: 0;">Todo o histórico de manutenções e registros foi preservado e está disponível para o novo proprietário no {{ config('app.name') }}.</p>
@endsection
