@extends('emails.layouts.base')

@php
    $isOverdue = $days_remaining !== null && $days_remaining < 0;
    $deadline = match (true) {
        $isOverdue => 'Vencido há ' . abs($days_remaining) . (abs($days_remaining) === 1 ? ' dia' : ' dias'),
        $days_remaining === 0 => 'Vence hoje',
        $days_remaining === 1 => 'Vence amanhã',
        $days_remaining !== null => "Faltam {$days_remaining} dias",
        default => null,
    };
    $status = match (true) {
        $isOverdue => 'Manutenção vencida',
        $days_remaining === 0 => 'Vence hoje',
        $days_remaining === 1 => 'Vence amanhã',
        $days_remaining !== null => 'Lembrete de manutenção',
        $mileage_reached => 'Quilometragem atingida',
        default => 'Alerta de manutenção',
    };
@endphp

@section('title', 'Um cuidado com seu veículo')
@section('eyebrow'){{ $status }}@endsection
@section('preheader'){{ $alert_title }} · Acompanhe os cuidados com seu veículo no LegadoCar.@endsection

@section('content')
    <p style="margin: 0 0 16px;">Olá, <strong style="color: #142e50;">{{ $user_name }}</strong>!</p>
    <p style="margin: 0;">
        @if($isOverdue)
            Uma manutenção do seu veículo passou da data prevista. Confira os detalhes e programe o próximo cuidado.
        @else
            Sua manutenção programada precisa de atenção. Confira os detalhes para manter o histórico do seu carro em dia.
        @endif
    </p>

    <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width: 100%; margin: 24px 0; border: 1px solid #e0e6ee; border-radius: 12px; background-color: #f4f6fa;">
        <tr>
            <td bgcolor="#f4f6fa" style="padding: 20px; background-color: #f4f6fa; border-radius: 12px;">
                <p style="margin: 0 0 16px; font-size: 18px; line-height: 26px; font-weight: 700; color: #142e50;">{{ $alert_title }}</p>
                <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width: 100%; table-layout: fixed;">
                    @if(!empty($vehicle_name) || !empty($vehicle_plate))
                        <tr>
                            <td width="45%" valign="top" style="padding: 8px 8px 8px 0; font-size: 12px; line-height: 20px; color: #697181; vertical-align: top;">Veículo</td>
                            <td align="right" style="padding: 8px 0; font-size: 13px; line-height: 20px; font-weight: 700; color: #142e50; text-align: right; overflow-wrap: break-word;">
                                {{ $vehicle_name ?? '' }}
                                @if(!empty($vehicle_plate))
                                    <br><span style="font-weight: 400; color: #4b586b;">{{ $vehicle_plate }}</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                    @if(!empty($service_type))
                        <tr>
                            <td width="45%" valign="top" style="padding: 8px 8px 8px 0; border-top: 1px solid #e0e6ee; font-size: 12px; line-height: 20px; color: #697181; vertical-align: top;">Serviço</td>
                            <td align="right" style="padding: 8px 0; border-top: 1px solid #e0e6ee; font-size: 13px; line-height: 20px; font-weight: 700; color: #142e50; text-align: right;">{{ $service_type }}</td>
                        </tr>
                    @endif
                    @if($days_remaining !== null)
                        <tr>
                            <td width="45%" valign="top" style="padding: 8px 8px 8px 0; border-top: 1px solid #e0e6ee; font-size: 12px; line-height: 20px; color: #697181; vertical-align: top;">Data prevista</td>
                            <td align="right" style="padding: 8px 0; border-top: 1px solid #e0e6ee; font-size: 13px; line-height: 20px; font-weight: 700; color: #142e50; text-align: right;">
                                {{ $date_due }}<br>
                                <span style="font-size: 12px; font-weight: 400; color: {{ $isOverdue ? '#b42318' : '#074793' }};">{{ $deadline }}</span>
                            </td>
                        </tr>
                    @endif
                    @if($mileage_reached)
                        <tr>
                            <td width="45%" valign="top" style="padding: 8px 8px 8px 0; border-top: 1px solid #e0e6ee; font-size: 12px; line-height: 20px; color: #697181; vertical-align: top;">Quilometragem</td>
                            <td align="right" style="padding: 8px 0; border-top: 1px solid #e0e6ee; font-size: 13px; line-height: 20px; font-weight: 700; color: #142e50; text-align: right;">
                                {{ number_format($mileage_due, 0, ',', '.') }} km
                                @if($current_mileage !== null)
                                    <br><span style="font-size: 12px; font-weight: 400; color: #074793;">Atual: {{ number_format($current_mileage, 0, ',', '.') }} km</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                </table>
                @if(!empty($alert_description))
                    <p style="margin: 14px 0 0; padding-top: 14px; border-top: 1px solid #e0e6ee; font-size: 13px; line-height: 21px; color: #4b586b;">
                        <strong style="color: #142e50;">Observações</strong><br>{{ $alert_description }}
                    </p>
                @endif
            </td>
        </tr>
    </table>

    <p style="margin: 0; font-size: 13px; line-height: 21px; color: #697181;">Depois de realizar o serviço, registre a manutenção no aplicativo para manter o histórico do veículo atualizado.</p>
@endsection
