@extends('emails.layouts.base')

@section('title', 'Um veículo espera por você')
@section('eyebrow', 'Convite para transferência')
@section('preheader', 'Você recebeu um convite para adicionar um veículo e seu histórico à sua garagem.')

@section('content')
    <p style="margin: 0 0 16px;">Olá!</p>
    <p style="margin: 0;"><strong style="color: #142e50;">{{ $sender_name }}</strong> convidou você para receber um veículo e todo o seu histórico no {{ config('app.name') }}.</p>

    @include('emails.partials.vehicle')

    <p style="margin: 0;">Acesse o convite para continuar a transferência para a sua garagem.</p>

    @include('emails.partials.action', ['actionUrl' => $invite_url, 'actionLabel' => 'Aceitar convite e receber veículo'])

    @include('emails.partials.note', [
        'noteTitle' => 'Não reconhece este convite?',
        'noteText' => 'Se você não conhece o remetente ou não tem interesse em receber o veículo, basta ignorar esta mensagem.',
    ])
@endsection
