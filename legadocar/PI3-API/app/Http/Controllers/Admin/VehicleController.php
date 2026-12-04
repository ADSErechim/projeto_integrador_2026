<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class VehicleController extends Controller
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

        $vehicles = QueryBuilder::for(Vehicle::query())
            ->withCount(['maintenances', 'maintenanceAlerts', 'transfers'])
            ->with([
                'user' => fn ($query) => $query
                    ->withTrashed()
                    ->select('id', 'name', 'email', 'document_type', 'document', 'deleted_at'),
                'activeTransfer' => fn ($query) => $query->select([
                    'vehicle_transfers.id',
                    'vehicle_transfers.vehicle_id',
                    'vehicle_transfers.status',
                    'vehicle_transfers.initiated_by',
                    'vehicle_transfers.expires_at',
                    'vehicle_transfers.created_at',
                ]),
            ])
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                'brand',
                'model',
                AllowedFilter::exact('plate'),
                AllowedFilter::exact('year'),
                AllowedFilter::callback('include_deleted', function (Builder $query, mixed $value): void {
                    if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $query->withTrashed();
                    }
                }),
                'created_at',
                'updated_at',
            )
            ->allowedSorts('model', 'brand', 'year', 'mileage', 'created_at', 'updated_at', 'maintenances_count')
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return $this->success(
            VehicleResource::collection($vehicles)->response()->getData(true),
            'Veículos recuperados com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @param int $id
     *
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $vehicle = Vehicle::query()
            ->withTrashed()
            ->withCount(['maintenances', 'maintenanceAlerts', 'transfers'])
            ->with([
                'user' => fn ($query) => $query
                    ->withTrashed()
                    ->select('id', 'name', 'email', 'document_type', 'document', 'deleted_at'),
                'activeTransfer' => fn ($query) => $query->select([
                    'vehicle_transfers.id',
                    'vehicle_transfers.vehicle_id',
                    'vehicle_transfers.status',
                    'vehicle_transfers.initiated_by',
                    'vehicle_transfers.expires_at',
                    'vehicle_transfers.created_at',
                ]),
            ])
            ->findOrFail($id);

        return $this->success(
            new VehicleResource($vehicle),
            'Veículo recuperado com sucesso.',
            Response::HTTP_OK
        );
    }
}
