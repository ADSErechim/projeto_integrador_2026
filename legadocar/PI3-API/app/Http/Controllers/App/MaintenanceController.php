<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreBatchMaintenanceRequest;
use App\Http\Resources\App\MaintenanceBasicResource;
use App\Http\Resources\App\MaintenanceFullResource;
use App\Models\Maintenance;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MaintenanceController extends Controller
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

        $userVehicleIds = $request->user()->vehicles()->select('id');

        $maintenances = QueryBuilder::for(
            Maintenance::whereIn('vehicle_id', $userVehicleIds)
        )
            ->with(['vehicle', 'serviceType', 'user'])
            ->allowedFilters(
                'vehicle_id',
                'service_type_id',
                'service_date',
                'mileage',
                'vehicle.plate'
            )
            ->allowedSorts('id', 'vehicle_id', 'service_date', 'mileage')
            ->defaultSort('-service_date')
            ->paginate($perPage);

        return $this->success(
            MaintenanceBasicResource::collection($maintenances)->response()->getData(true),
            'Manutenções recuperadas com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param StoreBatchMaintenanceRequest $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreBatchMaintenanceRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = (int)$request->user()->id;

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $this->authorize('addMaintenance', $vehicle);

        $createdMaintenances = DB::transaction(function () use ($vehicle, $validated, $userId) {
            $records = new Collection();
            $highestMileage = $vehicle->mileage;

            foreach ($validated['maintenances'] as $data) {
                $maintenance = $vehicle->maintenances()->create(
                    [
                        'user_id'         => $userId,
                        'service_type_id' => $data['service_type_id'],
                        'description'     => $data['description'] ?? null,
                        'cost'            => $data['cost'],
                        'service_date'    => $data['service_date'],
                        'mileage'         => $data['mileage'],
                        'payload'         => $data['payload'] ?? null,
                    ]
                );

                $records->push($maintenance);

                if ($data['mileage'] > $highestMileage) {
                    $highestMileage = $data['mileage'];
                }
            }

            if ($highestMileage > $vehicle->mileage) {
                $vehicle->update(['mileage' => $highestMileage]);
            }

            return $records->load(['serviceType', 'vehicle', 'maintenanceAttachments']);
        });

        return $this->success(
            MaintenanceFullResource::collection($createdMaintenances),
            'Manutenções registradas com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param Maintenance $maintenance
     *
     * @return JsonResponse
     */
    public function show(Maintenance $maintenance): JsonResponse
    {
        $this->authorize('view', $maintenance);

        $maintenance->loadMissing(['vehicle', 'serviceType', 'maintenanceAttachments']);

        return $this->success(
            new MaintenanceFullResource($maintenance),
            'Manutenção encontrada com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param Request $request
     * @param Vehicle $vehicle
     *
     * @return JsonResponse
     */
    public function byVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        $perPage = max(1, min($request->integer('per_page', self::MAX_PAGE_SIZE), self::MAX_PAGE_SIZE));

        $maintenances = QueryBuilder::for(
            $vehicle->maintenances()->with(['vehicle', 'serviceType'])
        )
            ->allowedFilters('service_type_id', 'service_date', 'mileage')
            ->allowedSorts('id', 'service_date', 'mileage')
            ->defaultSort('-service_date')
            ->paginate($perPage);

        return $this->success(
            MaintenanceBasicResource::collection($maintenances)->response()->getData(true),
            'Histórico de manutenções do veículo recuperado com sucesso',
            Response::HTTP_OK
        );
    }
}
