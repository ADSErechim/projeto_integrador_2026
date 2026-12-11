@extends('emails.layouts.base')

@section('title', 'Tudo certo com os e-mails')
@section('eyebrow', 'Teste de envio')
@section('preheader', 'Esta é uma mensagem de teste do serviço de e-mails do LegadoCar.')

@section('content')
    <p style="margin: 0 0 20px;"><span style="display: inline-block; padding: 5px 10px; border-radius: 6px; background-color: #e9f7ef; font-size: 12px; line-height: 18px; font-weight: 700; color: #12663b;">Serviço operacional</span></p>
    <p style="margin: 0 0 24px;">Se você recebeu esta mensagem, o serviço de envio de e-mails do {{ config('app.name') }} está configurado corretamente.</p>
    <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width: 100%; border: 1px solid #e0e6ee; border-radius: 12px; background-color: #f4f6fa;">
        <tr>
            <td bgcolor="#f4f6fa" style="padding: 18px 20px; background-color: #f4f6fa; border-radius: 12px; font-size: 13px; line-height: 22px; color: #4b586b;">
                <p style="margin: 0 0 8px;"><strong style="color: #142e50;">Ambiente</strong><br>{{ config('app.env') }}</p>
                <p style="margin: 0;"><strong style="color: #142e50;">Enviado em</strong><br>{{ now()->format('d/m/Y H:i:s') }}</p>
            </td>
        </tr>
    </table>
@endsection
