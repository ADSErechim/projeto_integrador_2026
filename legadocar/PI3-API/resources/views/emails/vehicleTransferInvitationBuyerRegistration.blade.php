@extends('emails.layouts.base')

@section('title', 'A história do seu carro começa aqui')
@section('eyebrow', 'Convite para o LegadoCar')
@section('preheader', 'Crie sua conta para continuar a transferência e receber o histórico do veículo.')

@section('content')
    <p style="margin: 0 0 16px;">Olá{{ !empty($buyer_name) ? ', ' . $buyer_name : '' }}!</p>
    <p style="margin: 0;"><strong style="color: #142e50;">{{ $owner_name }}</strong> iniciou a transferência de um veículo para você no {{ config('app.name') }}. Crie sua conta gratuita para continuar e receber o histórico completo do carro.</p>

    @include('emails.partials.vehicle')
    @include('emails.partials.action', ['actionUrl' => $registration_url, 'actionLabel' => 'Criar minha conta'])

    <p style="margin: 24px 0 0;">Depois de criar sua conta, entre em contato com <strong style="color: #142e50;">{{ $owner_name }}</strong> para continuar a transferência pelo aplicativo.</p>
@endsection
