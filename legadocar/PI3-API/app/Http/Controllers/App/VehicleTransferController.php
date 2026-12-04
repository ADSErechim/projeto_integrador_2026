<?php

namespace App\Http\Controllers\App;

use App\Exceptions\BusinessException;
use App\Exceptions\UserNotFoundException;
use App\Exceptions\VehicleTransferException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\InitiateVehicleTransferByBuyerRequest;
use App\Http\Requests\App\InitiateVehicleTransferByOwnerRequest;
use App\Http\Requests\App\ValidateTransferOtpRequest;
use App\Http\Resources\App\VehicleTransferBasicResource;
use App\Models\Vehicle;
use App\Models\VehicleTransfer;
use App\Services\VehicleTransferService;
use App\Support\PlateHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Random\RandomException;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VehicleTransferController extends Controller
{
    public function __construct(
        protected VehicleTransferService $transferService
    ) {}

    private const int MAX_PAGE_SIZE = 50; // Ajuste ou remova se já existir na classe pai

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', self::MAX_PAGE_SIZE), self::MAX_PAGE_SIZE));
        $userId = $request->user()->id;

        $baseQuery = VehicleTransfer::query()
            ->where(function ($query) use ($userId) {
                $query->where('current_owner_id', $userId)
                    ->orWhere('recipient_id', $userId);
            });

        $transfers = QueryBuilder::for($baseQuery)
            ->with([
                'vehicle',
                'currentOwner:id,name,email',
                'recipient:id,name,email',
            ])
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('initiated_by'),
                AllowedFilter::exact('vehicle_id'),
                'vehicle.plate',
            )
            ->allowedSorts('id', 'status', 'created_at', 'expires_at')
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return $this->success(
            VehicleTransferBasicResource::collection($transfers)->response()->getData(true),
            'Transferências recuperadas com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param InitiateVehicleTransferByOwnerRequest $request
     * @param Vehicle $vehicle
     *
     * @return JsonResponse
     * @throws BusinessException
     * @throws RandomException
     * @throws UserNotFoundException
     * @throws Throwable
     */
    public function startByOwner(InitiateVehicleTransferByOwnerRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $result = $this->transferService->initiate(
            $vehicle,
            $request->user(),
            $request->validated('recipient_email')
        );

        $transfer = $result['transfer'];

        return $this->success(
            [
                'transfer_id'  => $transfer->id,
                'vehicle_id'   => $transfer->vehicle_id,
                'status'       => $transfer->status,
                'initiated_by' => $transfer->initiated_by,
                'expires_at'   => $transfer->expires_at->toIso8601String(),
            ],
            'Processo de transferência iniciado. Os códigos de validação foram encaminhados por e-mail.',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param InitiateVehicleTransferByBuyerRequest $request
     *
     * @return JsonResponse
     * @throws BusinessException
     * @throws UserNotFoundException
     * @throws RandomException
     * @throws Throwable
     */
    public function startByBuyer(InitiateVehicleTransferByBuyerRequest $request): JsonResponse
    {
        $plateVariations = PlateHelper::getVariations($request->validated('plate'));
        $renavam = $request->validated('renavam');

        $vehicle = Vehicle::withTrashed()
            ->with(['user' => fn($q) => $q->withTrashed()])
            ->where(function ($query) use ($plateVariations, $renavam) {
                $query->whereIn('plate', $plateVariations)
                    ->orWhere('renavam', $renavam);
            })
            ->firstOrFail();

        $result = $this->transferService->initiate($vehicle, $request->user());
        $transfer = $result['transfer'];

        return $this->success(
            [
                'transfer_id'  => $transfer->id,
                'vehicle_id'   => $transfer->vehicle_id,
                'status'       => $transfer->status,
                'initiated_by' => $transfer->initiated_by,
                'expires_at'   => $transfer->expires_at->toIso8601String(),
            ],
            'Processo de transferência iniciado. Os códigos de validação foram encaminhados por e-mail.',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param ValidateTransferOtpRequest $request
     *
     * @return JsonResponse
     * @throws VehicleTransferException
     * @throws BusinessException
     * @throws Throwable
     */
    public function validateCode(ValidateTransferOtpRequest $request): JsonResponse
    {
        $user = $request->user();
        $code = $request->validated('code');

        $transfer = VehicleTransfer::query()
            ->where('expires_at', '>', now())
            ->where(function ($query) use ($user) {
                $query->where('current_owner_id', $user->id)
                    ->orWhere('recipient_id', $user->id);
            })
            ->latest()
            ->first();

        if (!$transfer) {
            throw VehicleTransferException::notFound();
        }

        $updatedTransfer = $this->transferService->validateCode($transfer, $user, $code);
        $isCompleted = $updatedTransfer->status === 'completed';

        return $this->success(
            [
                'transfer_id'         => $updatedTransfer->id,
                'status'              => $updatedTransfer->status,
                'owner_validated'     => !is_null($updatedTransfer->owner_validated_at),
                'recipient_validated' => !is_null($updatedTransfer->recipient_validated_at),
            ],
            $isCompleted
                ? 'Transferência concluída com sucesso! A titularidade do veículo foi atualizada.'
                : 'Código validado com sucesso. Aguardando a validação da outra parte.',
            Response::HTTP_OK
        );
    }

    /**
     * @param Request $request
     * @param VehicleTransfer $transfer
     *
     * @return JsonResponse
     * @throws VehicleTransferException
     */
    public function show(Request $request, VehicleTransfer $transfer): JsonResponse
    {
        $this->ensureUserCanAccessTransfer($request->user()->id, $transfer);

        $transfer->loadMissing('vehicle');

        return $this->success(
            [
                'id'                  => $transfer->id,
                'vehicle'             => [
                    'id'    => $transfer->vehicle->id,
                    'model' => $transfer->vehicle->model,
                    'plate' => $transfer->vehicle->plate,
                ],
                'status'              => $transfer->status,
                'initiated_by'        => $transfer->initiated_by,
                'owner_validated'     => !is_null($transfer->owner_validated_at),
                'recipient_validated' => !is_null($transfer->recipient_validated_at),
                'expires_at'          => $transfer->expires_at->toIso8601String(),
            ],
            'Status da transferência retornado com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * Cancela uma transferência pendente.
     *
     * @throws VehicleTransferException
     */
    public function cancel(Request $request, VehicleTransfer $transfer): JsonResponse
    {
        $this->ensureUserCanAccessTransfer($request->user()->id, $transfer);

        if ($transfer->status !== 'pending') {
            throw VehicleTransferException::notPending();
        }

        $transfer->update(['status' => 'cancelled']);

        return $this->success(null, 'Transferência cancelada com sucesso.', Response::HTTP_OK);
    }

    /**
     * Centraliza a validação de autorização sobre a transferência.
     *
     * @throws VehicleTransferException
     */
    private function ensureUserCanAccessTransfer(int $userId, VehicleTransfer $transfer): void
    {
        if (!in_array($userId, [$transfer->current_owner_id, $transfer->recipient_id], true)) {
            throw VehicleTransferException::unauthorized();
        }
    }
}
