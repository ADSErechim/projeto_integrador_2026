<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\UserNotFoundException;
use App\Models\EmailQueue;
use App\Models\InviteRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class VehicleTransferService
{
    private const int OTP_EXPIRATION_MINUTES = 2880; // 48 horas
    private const int MAX_ATTEMPTS = 3;
    private const int MAX_VEHICLES_PER_USER = 5;

    /**
     * @param Vehicle $vehicle
     * @param User $requester
     * @param string|null $recipientEmail
     *
     * @return array
     * @throws Throwable
     */
    public function initiate(Vehicle $vehicle, User $requester, ?string $recipientEmail = null): array
    {
        $currentOwner = $vehicle->user;

        if (!$currentOwner) {
            throw new BusinessException('Veículo não possui um proprietário associado.');
        }

        // Se o solicitante for o dono atual (Push)
        if ($requester->id === $currentOwner->id) {
            $initiatedBy = 'owner';
            $recipient = User::where('email', $recipientEmail)->first();

            if (!$recipient) {
                $invite = InviteRequest::firstOrCreate(
                    [
                        'sender_id'   => $currentOwner->id,
                        'vehicle_id'  => $vehicle->id,
                        'email'       => $recipientEmail,
                        'accepted_at' => null,
                    ],
                    [
                        'code' => Str::random(64),
                    ]
                );

                throw UserNotFoundException::forTransferInvite((string) $recipientEmail, $invite->code);
            }

            if ($recipient->id === $currentOwner->id) {
                throw new BusinessException('Você já é o proprietário deste veículo.');
            }

            $this->ensureRecipientHasGarageSpace($recipient->id);
        } else {
            // Se o solicitante for o comprador (Pull)
            $initiatedBy = 'buyer';
            $recipient = $requester;
            $recipientEmail = $requester->email;

            if ($recipient->id === $currentOwner->id) {
                throw new BusinessException('Você já é o proprietário deste veículo.');
            }
        }

        return DB::transaction(function () use ($vehicle, $currentOwner, $recipient, $recipientEmail, $initiatedBy) {
            // Invalida transferências pendentes anteriores de forma atômica
            VehicleTransfer::where('vehicle_id', $vehicle->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            // Gera os dois códigos numéricos de 6 dígitos
            $ownerOtp = (string) random_int(100000, 999999);
            $recipientOtp = (string) random_int(100000, 999999);
            $expiresAt = now()->addMinutes(self::OTP_EXPIRATION_MINUTES);

            $transfer = VehicleTransfer::create(
                [
                    'vehicle_id'         => $vehicle->id,
                    'current_owner_id'   => $currentOwner->id,
                    'recipient_id'       => $recipient->id,
                    'recipient_email'    => $recipientEmail,
                    'initiated_by'       => $initiatedBy,
                    'owner_otp_hash'     => Hash::make($ownerOtp),
                    'recipient_otp_hash' => Hash::make($recipientOtp),
                    'status'             => 'pending',
                    'expires_at'         => $expiresAt,
                ]
            );

            $this->dispatchTransferEmails($vehicle, $currentOwner, $recipient, $ownerOtp, $recipientOtp);

            return [
                'transfer'      => $transfer,
                'owner_otp'     => $ownerOtp,
                'recipient_otp' => $recipientOtp,
            ];
        });
    }

    /**
     * @param VehicleTransfer $transfer
     * @param User $user
     * @param string $code
     *
     * @return VehicleTransfer
     * @throws Throwable
     */
    public function validateCode(VehicleTransfer $transfer, User $user, string $code): VehicleTransfer
    {
        $errorMessage = null;

        $result = DB::transaction(function () use ($transfer, $user, $code, &$errorMessage) {
            $lockedTransfer = VehicleTransfer::where('id', $transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTransferIsValid($lockedTransfer);

            $isOwner = $user->id === $lockedTransfer->current_owner_id;
            $isRecipient = $user->id === $lockedTransfer->recipient_id;

            if (!$isOwner && !$isRecipient) {
                throw new BusinessException('Você não tem autorização para validar esta transferência.');
            }

            $expectedHash = $isOwner ? $lockedTransfer->recipient_otp_hash : $lockedTransfer->owner_otp_hash;

            if (!Hash::check($code, $expectedHash)) {
                $lockedTransfer->increment('failed_attempts');

                if ($lockedTransfer->failed_attempts >= self::MAX_ATTEMPTS) {
                    $lockedTransfer->update(['status' => 'cancelled']);
                    $errorMessage = 'Número máximo de tentativas excedido. Transferência cancelada por segurança.';
                } else {
                    $errorMessage = 'Código de validação incorreto.';
                }

                // Retorna normalmente para que o Laravel faça COMMIT do incremento/cancelamento
                return $lockedTransfer;
            }

            if ($isOwner) {
                $lockedTransfer->owner_validated_at = now();
            } else {
                $lockedTransfer->recipient_validated_at = now();
            }

            $lockedTransfer->save();

            if ($lockedTransfer->owner_validated_at && $lockedTransfer->recipient_validated_at) {
                return $this->completeTransfer($lockedTransfer);
            }

            return $lockedTransfer;
        });

        if ($errorMessage !== null) {
            throw new BusinessException($errorMessage);
        }

        return $result;
    }

    /**
     * Conclui uma transferência (pending ou expired) via mediação administrativa
     * mediante confirmação do RENAVAM, restaurando o veículo caso esteja excluído.
     *
     * @param VehicleTransfer $transfer
     * @param string $renavam
     *
     * @return VehicleTransfer
     * @throws Throwable
     */
    public function completeByMediation(VehicleTransfer $transfer, string $renavam): VehicleTransfer
    {
        return DB::transaction(function () use ($transfer, $renavam) {
            $lockedTransfer = VehicleTransfer::where('id', $transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($lockedTransfer->status, ['pending', 'expired'], true)) {
                throw new BusinessException("Esta transferência está com status '{$lockedTransfer->status}' e não pode ser concluída.");
            }

            $recipient = $lockedTransfer->recipient;
            if (!$lockedTransfer->recipient_id || !$recipient) {
                throw new BusinessException('O usuário destinatário não existe ou teve a conta removida.');
            }

            // Busca incluindo excluídos para permitir restaurar o veículo
            $vehicle = $lockedTransfer->vehicle()
                ->withTrashed()
                ->lockForUpdate()
                ->firstOrFail();

            if ($vehicle->user_id === $recipient->id) {
                throw new BusinessException('O destinatário já é o proprietário atual deste veículo.');
            }

            if (blank($vehicle->renavam)) {
                throw new BusinessException('Este veículo não possui RENAVAM cadastrado para validação.');
            }

            $storedRenavam = preg_replace('/\D/', '', (string) $vehicle->renavam);
            $providedRenavam = preg_replace('/\D/', '', $renavam);

            if ($providedRenavam === '' || !hash_equals($storedRenavam, $providedRenavam)) {
                throw new BusinessException('O RENAVAM informado não confere com o cadastro do veículo.');
            }

            // Cancela outras transferências pendentes do mesmo veículo
            VehicleTransfer::where('vehicle_id', $vehicle->id)
                ->where('id', '!=', $lockedTransfer->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            return $this->completeTransfer($lockedTransfer);
        });
    }

    /**
     * @param VehicleTransfer $transfer
     *
     * @return VehicleTransfer
     * @throws BusinessException
     */
    private function completeTransfer(VehicleTransfer $transfer): VehicleTransfer
    {
        $newOwner = User::where('id', $transfer->recipient_id)
            ->lockForUpdate()
            ->firstOrFail();

        $vehicle = $transfer->vehicle()
            ->withTrashed()
            ->lockForUpdate()
            ->firstOrFail();

        $formerOwner = $transfer->currentOwner()->withTrashed()->first();

        $this->ensureRecipientHasGarageSpace($newOwner->id);

        if ($vehicle->trashed()) {
            $vehicle->restore();
        }

        $vehicle->update(
            [
                'user_id' => $transfer->recipient_id,
            ]
        );

        $transfer->update(
            [
                'status' => 'completed',
            ]
        );

        $this->dispatchCompletionEmails($vehicle, $formerOwner, $newOwner);

        return $transfer;
    }

    /**
     * @param VehicleTransfer $transfer
     *
     * @return void
     * @throws BusinessException
     */
    private function ensureTransferIsValid(VehicleTransfer $transfer): void
    {
        if ($transfer->status !== 'pending') {
            throw new BusinessException("Esta transferência já está {$transfer->status}.");
        }

        if ($transfer->expires_at->isPast()) {
            $transfer->update(['status' => 'expired']);
            throw new BusinessException('A solicitação de transferência expirou.');
        }
    }

    /**
     * @param Vehicle $vehicle
     * @param User $owner
     * @param User $recipient
     * @param string $ownerOtp
     * @param string $recipientOtp
     *
     * @return void
     */
    private function dispatchTransferEmails(
        Vehicle $vehicle,
        User    $owner,
        User    $recipient,
        string  $ownerOtp,
        string  $recipientOtp
    ): void
    {
        EmailQueue::create(
            [
                'recipient' => $owner->email,
                'subject'   => "Solicitação de Transferência: {$vehicle->model} ({$vehicle->plate})",
                'template'  => 'vehicleTransferOwner',
                'payload'   => [
                    'owner_name'      => $owner->name,
                    'buyer_name'      => $recipient->name,
                    'buyer_email'     => $recipient->email,
                    'vehicle_model'   => $vehicle->model,
                    'vehicle_plate'   => $vehicle->plate,
                    'code'            => $ownerOtp,
                    'expires_minutes' => self::OTP_EXPIRATION_MINUTES,
                ],
            ]
        );

        EmailQueue::create(
            [
                'recipient' => $recipient->email,
                'subject'   => "Código de Validação de Transferência: {$vehicle->model}",
                'template'  => 'vehicleTransferBuyer',
                'payload'   => [
                    'buyer_name'      => $recipient->name,
                    'owner_name'      => $owner->name,
                    'vehicle_model'   => $vehicle->model,
                    'vehicle_plate'   => $vehicle->plate,
                    'code'            => $recipientOtp,
                    'expires_minutes' => self::OTP_EXPIRATION_MINUTES,
                ],
            ]
        );
    }

    /**
     * @param Vehicle $vehicle
     * @param User|null $formerOwner
     * @param User $newOwner
     *
     * @return void
     */
    private function dispatchCompletionEmails(Vehicle $vehicle, ?User $formerOwner, User $newOwner): void
    {
        if ($formerOwner && !$formerOwner->trashed()) {
            EmailQueue::create(
                [
                    'recipient' => $formerOwner->email,
                    'subject'   => "Transferência Concluída: {$vehicle->model} ({$vehicle->plate})",
                    'template'  => 'vehicleTransferCompletedFormerOwner',
                    'payload'   => [
                        'user_name'     => $formerOwner->name,
                        'vehicle_model' => $vehicle->model,
                        'vehicle_plate' => $vehicle->plate,
                        'new_owner'     => $newOwner->name,
                    ],
                ]
            );
        }

        EmailQueue::create(
            [
                'recipient' => $newOwner->email,
                'subject'   => "Veículo Adicionado à Garagem: {$vehicle->model} ({$vehicle->plate})",
                'template'  => 'vehicleTransferCompletedNewOwner',
                'payload'   => [
                    'user_name'     => $newOwner->name,
                    'vehicle_model' => $vehicle->model,
                    'vehicle_plate' => $vehicle->plate,
                ],
            ]
        );
    }

    /**
     * @param int $recipientId
     * @return void
     * @throws BusinessException
     */
    private function ensureRecipientHasGarageSpace(int $recipientId): void
    {
        $activeVehiclesCount = Vehicle::where('user_id', $recipientId)->count();

        if ($activeVehiclesCount >= self::MAX_VEHICLES_PER_USER) {
            throw new BusinessException(
                sprintf('O destinatário já atingiu o limite máximo de %d veículos na garagem.', self::MAX_VEHICLES_PER_USER)
            );
        }
    }
}
