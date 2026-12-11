@extends('emails.layouts.base')

@section('title', 'Confirme seu acesso')
@section('eyebrow', 'Conta e segurança')
@section('preheader', 'Seu código de confirmação do LegadoCar é válido por 10 minutos.')

@section('content')
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $name }}</strong>!</p>
    <p style="margin: 0;">Use o código abaixo no aplicativo para continuar com sua solicitação.</p>

    @include('emails.partials.code', ['expiresMinutes' => 10])

    @include('emails.partials.note', [
        'noteTitle' => 'Mantenha seu código em segurança',
        'noteText' => 'Não compartilhe este código com outras pessoas. Se você não fez esta solicitação, pode ignorar este e-mail.',
    ])
@endsection
