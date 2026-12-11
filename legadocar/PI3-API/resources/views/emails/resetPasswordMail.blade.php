@extends('emails.layouts.base')

@section('title', 'Vamos recuperar seu acesso')
@section('eyebrow', 'Recuperação de senha')
@section('preheader', 'Use seu código de uso único para criar uma nova senha no LegadoCar.')

@section('content')
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $name }}</strong>!</p>
    <p style="margin: 0;">Recebemos uma solicitação para redefinir a senha da sua conta. Digite este código no aplicativo para criar uma nova senha.</p>

    @include('emails.partials.code', ['expiresMinutes' => 10, 'codeLabel' => 'Seu código de recuperação'])

    @include('emails.partials.note', [
        'noteTitle' => 'Não solicitou a troca de senha?',
        'noteText' => 'Ignore esta mensagem. Sua senha atual permanece a mesma. Por segurança, não compartilhe este código com ninguém.',
    ])
@endsection
