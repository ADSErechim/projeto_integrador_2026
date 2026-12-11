<?php

namespace App\Http\Controllers\App;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\EmailQueue;
use App\Models\InviteRequest;
use App\Models\User;
use App\Services\VehicleTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class InviteController extends Controller
{
    /**
     * @param VehicleTransferService $transferService
     */
    public function __construct(
        private readonly VehicleTransferService $transferService
    ) {}

    /**
     * Dispara o e-mail de convite após o proprietário confirmar a ação no front.
     *
     * @param Request $request
     *
     * @return JsonResponse
     * @throws BusinessException
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'invite_code' => ['required', 'string'],
            ]
        );

        $invite = InviteRequest::pending()
            ->with(['sender', 'vehicle'])
            ->where('code', $validated['invite_code'])
            ->first();

        if (!$invite) {
            throw new BusinessException('Convite não encontrado ou já utilizado.');
        }

        if ($invite->sender_id !== $request->user()->id) {
            throw new BusinessException('Você não tem permissão para enviar este convite.');
        }

        $baseUrl = rtrim((string) env('FRONTEND_URL'), '/');
        $inviteUrl = "{$baseUrl}/?invite={$invite->code}";

        EmailQueue::create(
            [
                'recipient' => $invite->email,
                'subject'   => "{$invite->sender->name} convidou você para receber um veículo no LegadoCar",
                'template'  => 'vehicleTransferInvite',
                'payload'   => [
                    'sender_name'   => $invite->sender->name,
                    'vehicle_model' => $invite->vehicle->model,
                    'vehicle_plate' => $invite->vehicle->plate,
                    'invite_code'   => $invite->code,
                    'invite_url'    => $inviteUrl,
                ],
            ]
        );

        return $this->success(null, 'Convite enviado com sucesso.');
    }

    /**
     * Valida o vínculo entre o e-mail cadastrado e o convite, efetivando o aceite
     * e iniciando automaticamente a transferência com duplo OTP.
     *
     * @param Request $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function accept(Request $request): JsonResponse
    {
        $validated = $request->validate(

            [
                'invite_code' => ['required', 'string'],
                'email'       => ['nullable', 'email'],
            ]
        );

        $registeredEmail = $request->user()?->email ?? ($validated['email'] ?? null);

        if (!$registeredEmail) {
            throw new BusinessException('Informe o e-mail cadastrado para validar o convite.');
        }

        $transferData = DB::transaction(function () use ($validated, $registeredEmail) {
            $invite = InviteRequest::pending()
                ->with(['sender', 'vehicle'])
                ->where('code', $validated['invite_code'])
                ->lockForUpdate()
                ->first();

            if (!$invite) {
                throw new BusinessException('Este convite é inválido ou já foi aceito.');
            }

            if (mb_strtolower($registeredEmail) !== mb_strtolower($invite->email)) {
                throw new BusinessException('O e-mail cadastrado não corresponde ao destinatário deste convite.');
            }

            $recipient = User::where('email', $invite->email)->first();

            if (!$recipient) {
                throw new BusinessException('Conclua o cadastro antes de aceitar o convite.');
            }

            $invite->update(
                [
                    'accepted_at' => now(),
                ]
            );

            return $this->transferService->initiate(
                vehicle:        $invite->vehicle,
                requester:      $invite->sender,
                recipientEmail: $invite->email
            );
        });

        return $this->success(
            [
                'transfer_id' => $transferData['transfer']->id,
            ],
            'Convite aceito e transferência iniciada. Verifique seu e-mail para obter o código de validação.'
        );
    }
}
