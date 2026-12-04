<?php

namespace Tests\Fixtures;

final class EmailTemplateFixtures
{
    public static function templates(): array
    {
        $vehicle = ['vehicle_model' => 'Volkswagen Polo 1.0 TSI', 'vehicle_plate' => 'ABC1D23'];

        return [
            'verificationMail' => [
                'label' => 'Código de verificação',
                'payload' => ['name' => 'Marina Oliveira', 'code' => '012345'],
                'expected' => ['Marina Oliveira', '012345', '10 minutos'],
            ],
            'resetPasswordMail' => [
                'label' => 'Recuperação de senha',
                'payload' => ['name' => 'Marina Oliveira', 'code' => '067890'],
                'expected' => ['Marina Oliveira', '067890', '10 minutos'],
            ],
            'vehicleTransferOwner' => [
                'label' => 'Transferência · proprietário',
                'payload' => $vehicle + [
                    'owner_name' => 'Marina Oliveira', 'buyer_name' => 'Rafael Costa',
                    'buyer_email' => 'rafael@example.invalid', 'code' => '024680', 'expires_minutes' => 15,
                ],
                'expected' => ['Marina Oliveira', 'Rafael Costa', 'rafael@example.invalid', '024680', '15 minutos', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'vehicleTransferBuyer' => [
                'label' => 'Transferência · comprador',
                'payload' => $vehicle + [
                    'buyer_name' => 'Rafael Costa', 'owner_name' => 'Marina Oliveira',
                    'code' => '013579', 'expires_minutes' => 15,
                ],
                'expected' => ['Rafael Costa', 'Marina Oliveira', '013579', '15 minutos', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'vehicleTransferInvite' => [
                'label' => 'Convite para receber veículo',
                'payload' => $vehicle + [
                    'sender_name' => 'Marina Oliveira', 'invite_code' => 'nao-exibir-codigo-cru',
                    'invite_url' => 'https://app.example.invalid/?invite=demo%2B123&source=email',
                ],
                'expected' => ['Marina Oliveira', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'vehicleTransferCompletedFormerOwner' => [
                'label' => 'Transferência concluída · antigo proprietário',
                'payload' => $vehicle + ['user_name' => 'Marina Oliveira', 'new_owner' => 'Rafael Costa'],
                'expected' => ['Marina Oliveira', 'Rafael Costa', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'vehicleTransferCompletedNewOwner' => [
                'label' => 'Transferência concluída · novo proprietário',
                'payload' => $vehicle + ['user_name' => 'Rafael Costa'],
                'expected' => ['Rafael Costa', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'vehicleTransferInvitationBuyerRegistration' => [
                'label' => 'Convite para criar conta',
                'payload' => $vehicle + [
                    'buyer_name' => 'Rafael Costa', 'owner_name' => 'Marina Oliveira',
                    'registration_url' => 'https://app.example.invalid/cadastro?invite=demo%2B123&source=email',
                ],
                'expected' => ['Rafael Costa', 'Marina Oliveira', 'Volkswagen Polo 1.0 TSI', 'ABC1D23'],
            ],
            'maintenance-alert' => [
                'label' => 'Lembrete de manutenção',
                'payload' => [
                    'user_name' => 'Marina Oliveira', 'alert_id' => 999,
                    'alert_title' => 'Troca de óleo e filtro',
                    'alert_description' => 'Usar óleo 5W-30 conforme o manual do veículo.',
                    'service_type' => 'Troca de óleo', 'vehicle_name' => 'Volkswagen Polo 1.0 TSI',
                    'vehicle_plate' => 'ABC1D23', 'date_due' => '24/11/2026',
                    'days_remaining' => 1, 'mileage_due' => 60000, 'current_mileage' => 60250,
                    'mileage_reached' => true,
                ],
                'expected' => ['Marina Oliveira', 'Troca de óleo e filtro', '5W-30', 'Troca de óleo', 'Volkswagen Polo 1.0 TSI', 'ABC1D23', '24/11/2026', '60.000 km', '60.250 km'],
            ],
            'test' => [
                'label' => 'Teste do serviço de e-mail',
                'payload' => [],
                'expected' => ['testing', 'LegadoCar'],
            ],
        ];
    }
}
