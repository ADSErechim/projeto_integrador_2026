<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediateCompleteVehicleTransferRequest;
use App\Http\Resources\Admin\VehicleTransferResource;
use App\Models\VehicleTransfer;
use App\Services\VehicleTransferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VehicleTransferController extends Controller
{
    private const int MAX_PAGE_SIZE = 15;

    /**
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', self::MAX_PAGE_SIZE), self::MAX_PAGE_SIZE));

        $transfers = QueryBuilder::for(VehicleTransfer::query())
            ->with($this->transferRelations())
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('initiated_by'),
                AllowedFilter::exact('vehicle_id'),
                AllowedFilter::exact('current_owner_id'),
                AllowedFilter::exact('recipient_id'),
                'recipient_email',
                AllowedFilter::callback('plate', function (Builder $query, mixed $value): void {
                    $query->whereHas('vehicle', function (Builder $vehicleQuery) use ($value): void {
                        $vehicleQuery->withTrashed()->where('plate', 'like', "%{$value}%");
                    });
                }),
                'created_at',
                'expires_at',
            )
            ->allowedSorts('status', 'initiated_by', 'failed_attempts', 'expires_at', 'created_at', 'updated_at')
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return $this->success(
            VehicleTransferResource::collection($transfers)->response()->getData(true),
            'Transferências recuperadas com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @param VehicleTransfer $transfer
     *
     * @return JsonResponse
     */
    public function show(VehicleTransfer $transfer): JsonResponse
    {
        $transfer->load($this->transferRelations());

        return $this->success(
            new VehicleTransferResource($transfer),
            'Transferência recuperada com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @param MediateCompleteVehicleTransferRequest $request
     * @param VehicleTransfer $transfer
     * @param VehicleTransferService $transferService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function mediateComplete(
        MediateCompleteVehicleTransferRequest $request,
        VehicleTransfer $transfer,
        VehicleTransferService $transferService
    ): JsonResponse {
        $completedTransfer = $transferService->completeByMediation(
            $transfer,
            $request->validated('renavam')
        );

        $completedTransfer->load($this->transferRelations());

        return $this->success(
            new VehicleTransferResource($completedTransfer),
            'Transferência concluída com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @return mixed
     */
    private function transferRelations(): array
    {
        $userSelect = fn ($query) => $query
            ->withTrashed()
            ->select('id', 'name', 'email', 'document_type', 'document', 'deleted_at');

        return [
            'vehicle' => fn ($query) => $query
                ->withTrashed()
                ->select('id', 'brand', 'model', 'year', 'plate', 'renavam', 'deleted_at'),
            'currentOwner' => $userSelect,
            'recipient' => $userSelect,
        ];
    }
}
