<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreMaintenanceAlertRequest;
use App\Http\Requests\App\UpdateMaintenanceAlertRequest;
use App\Http\Resources\App\MaintenanceAlertBasicResource;
use App\Http\Resources\App\MaintenanceAlertFullResource;
use App\Models\MaintenanceAlert;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceAlertController extends Controller
{
    private const int MAX_PAGE_SIZE = 15;

    /**
     * @param Request $request
     * @param Vehicle $vehicle
     * @return JsonResponse
     */
    public function byVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        $perPage = max(1, min($request->integer('per_page', self::MAX_PAGE_SIZE), self::MAX_PAGE_SIZE));

        $alerts = QueryBuilder::for(
            $vehicle->maintenanceAlerts()->with(['serviceType', 'user'])
        )
            ->allowedFilters(
                'status',
                'service_type_id',
                'date_due',
                'mileage_due',
            )
            ->allowedSorts('id', 'date_due', 'mileage_due', 'status', 'created_at')
            ->defaultSort('date_due')
            ->paginate($perPage);

        return $this->success(
            MaintenanceAlertBasicResource::collection($alerts)->response()->getData(true),
            'Alertas de manutenção do veículo recuperados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param StoreMaintenanceAlertRequest $request
     * @param Vehicle $vehicle
     * @return JsonResponse
     */
    public function store(StoreMaintenanceAlertRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $validated = $request->validated();
        $validated['user_id'] = (int) $request->user()->id;

        $alert = $vehicle->maintenanceAlerts()->create($validated);

        return $this->success(
            new MaintenanceAlertFullResource($alert->load(['serviceType', 'user', 'vehicle'])),
            'Alerta de manutenção registrado com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param Vehicle $vehicle
     * @param MaintenanceAlert $maintenanceAlert
     * @return JsonResponse
     */
    public function show(Vehicle $vehicle, MaintenanceAlert $maintenanceAlert): JsonResponse
    {
        $this->authorize('view', $maintenanceAlert);

        $maintenanceAlert->loadMissing(['vehicle', 'serviceType', 'user']);

        return $this->success(
            new MaintenanceAlertFullResource($maintenanceAlert),
            'Alerta de manutenção encontrado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param UpdateMaintenanceAlertRequest $request
     * @param Vehicle $vehicle
     * @param MaintenanceAlert $maintenanceAlert
     * @return JsonResponse
     */
    public function update(
        UpdateMaintenanceAlertRequest $request,
        Vehicle $vehicle,
        MaintenanceAlert $maintenanceAlert
    ): JsonResponse {
        $this->authorize('update', $maintenanceAlert);

        $maintenanceAlert->update($request->validated());

        return $this->success(
            new MaintenanceAlertFullResource($maintenanceAlert->fresh(['serviceType', 'user', 'vehicle'])),
            'Alerta de manutenção atualizado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * Cancela o alerta respeitando a regra de histórico (sem remoção física).
     *
     * @param Vehicle $vehicle
     * @param MaintenanceAlert $maintenanceAlert
     * @return JsonResponse
     */
    public function destroy(Vehicle $vehicle, MaintenanceAlert $maintenanceAlert): JsonResponse
    {
        $this->authorize('delete', $maintenanceAlert);

        $maintenanceAlert->update([
            'status' => 'cancelled',
        ]);

        return $this->success(
            null,
            'Alerta de manutenção cancelado com sucesso',
            Response::HTTP_OK
        );
    }
}
