<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\VehicleConflictException;
use App\Models\Vehicle;
use App\Models\VehicleTransfer;
use App\Support\PlateHelper;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\QueryBuilder;

class VehicleService
{
    const int MAX_PAGE_SIZE = 15;
    const int LIMIT_VEHICLES_PER_USER = 5;

    /**
     * Lista os veículos filtrados e paginados de um usuário.
     */
    public function listForUser(int $userId, ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = ($perPage && $perPage <= self::MAX_PAGE_SIZE) ? $perPage : self::MAX_PAGE_SIZE;

        return QueryBuilder::for(Vehicle::class)
            ->where('user_id', $userId)
            ->allowedFilters('brand', 'model', 'year', 'plate')
            ->allowedSorts('brand', 'model', 'year', 'mileage')
            ->paginate($perPage);
    }

    /**
     * Cria um novo veículo associado ao usuário.
     *
     * @throws BusinessException|VehicleConflictException
     */
    public function createForUser(int $userId, array $data): Vehicle
    {
        if ($this->hasMaxStoredVehicles($userId)) {
            throw new BusinessException('O limite de veículos foi atingido para o usuário.');
        }

        $plate = strtoupper(preg_replace('/[^A-Z0-9]/', '', $data['plate']));
        $renavam = trim($data['renavam']);

        $plateVariations = PlateHelper::getVariations($plate);

        // 1. Busca com withTrashed() e clausura agrupada para evitar conflito com UNIQUE
        $existingVehicle = Vehicle::withTrashed()
            ->with(['user' => fn ($q) => $q->withTrashed()])
            ->where(function ($query) use ($plateVariations, $renavam) {
                $query->whereIn('plate', $plateVariations)
                    ->orWhere('renavam', $renavam);
            })
            ->first();

        if ($existingVehicle) {
            if ($existingVehicle->user_id === $userId) {
                $existingVehicle->restore();
                return $existingVehicle;
            }

            $this->handleVehicleConflict($existingVehicle, $userId);
        }

        // 2. Garante que campos sensíveis não sejam sobrescritos via mass assignment
        $safeData = Arr::except($data, ['user_id']);

        $vehicle = new Vehicle(array_merge($safeData, [
            'plate'   => $plate,
            'renavam' => $renavam,
            'mileage' => $data['mileage'] ?? 0,
        ]));

        $vehicle->user_id = $userId;
        $vehicle->save();

        return $vehicle;
    }

    /**
     * Avalia os cenários de colisão e dispara a exceção correspondente.
     *
     * @throws BusinessException|VehicleConflictException
     */
    private function handleVehicleConflict(Vehicle $existingVehicle, int $currentUserId): void
    {
        $owner = $existingVehicle->user;

        // Cenário 0: O veículo foi excluído (Soft Delete)
        if ($existingVehicle->trashed()) {
            if ($existingVehicle->user_id !== $currentUserId) {
                // O dono anterior deletou o carro, liberando o histórico para um novo dono
                throw new VehicleConflictException(
                    'VEHICLE_PREVIOUSLY_DELETED',
                    'Este veículo já esteve na plataforma mas foi desvinculado pelo antigo proprietário.',
                    [
                        'vehicle_id'   => $existingVehicle->id,
                        'can_restore'  => true,
                        'can_transfer' => false,
                    ]
                );
            }
        }

        // Cenário 1: O carro já pertence ao usuário logado e está ativo
        if ($owner && $owner->id === $currentUserId) {
            throw new BusinessException('Este veículo já está cadastrado na sua garagem.');
        }

        // Cenário 2: Dono anterior excluiu a conta ou está inativo
        if (! $owner || $owner->trashed()) {
            throw new VehicleConflictException(
                'VEHICLE_OWNER_INACTIVE',
                'Veículo registrado, mas a conta do proprietário anterior está inativa.',
                [
                    'vehicle_id'      => $existingVehicle->id,
                    'can_transfer'    => false,
                    'action_required' => 'CONTACT_SUPPORT',
                ]
            );
        }

        // Cenário 3: Já existe transferência ativa em andamento
        $hasPendingTransfer = VehicleTransfer::where('vehicle_id', $existingVehicle->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->exists();

        if ($hasPendingTransfer) {
            throw new VehicleConflictException(
                'TRANSFER_ALREADY_IN_PROGRESS',
                'Já existe uma solicitação de transferência ativa para este veículo.',
                [
                    'vehicle_id' => $existingVehicle->id,
                ]
            );
        }

        // Cenário 4: Dono ativo -> Sugere transferência de posse
        throw new VehicleConflictException(
            'VEHICLE_ALREADY_REGISTERED',
            'Este veículo já possui cadastro. Deseja solicitar a transferência do histórico?',
            [
                'vehicle_id'   => $existingVehicle->id,
                'model'        => $existingVehicle->model,
                'plate'        => $existingVehicle->plate,
                'can_transfer' => true,
                'owner_hint'   => Str::mask($owner->email, '*', 2, -6),
            ]
        );
    }

    /**
     * Atualiza dados cadastrais protegendo campos imutáveis e odômetro.
     */
    public function update(Vehicle $vehicle, array $data): Vehicle
    {
        // Impede troca de dono e alteração de placa/renavam em updates simples
        $updatableData = Arr::except($data, ['user_id', 'plate', 'renavam']);

        // Se informou KM no update manual, aplica a regra estrita de não retroceder
        if (isset($updatableData['mileage'])) {
            if ($updatableData['mileage'] < $vehicle->mileage) {
                throw new BusinessException("A quilometragem informada ({$updatableData['mileage']} km) não pode ser menor que a atual ({$vehicle->mileage} km).");
            }
        }

        $vehicle->update($updatableData);
        return $vehicle;
    }

    /**
     * Remove um veículo (Soft Delete).
     */
    public function delete(Vehicle $vehicle): bool
    {
        return (bool) $vehicle->delete();
    }

    /**
     * Verifica se o usuário atingiu o limite de veículos ativos.
     */
    private function hasMaxStoredVehicles(int $userId): bool
    {
        return Vehicle::query()
                ->where('user_id', $userId)
                ->count('id') >= self::LIMIT_VEHICLES_PER_USER;
    }
}
