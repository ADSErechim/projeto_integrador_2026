<?php

namespace App\Http\Controllers\App;

use App\Exceptions\BusinessException;
use App\Exceptions\VehicleConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreVehicleRequest;
use App\Http\Requests\App\UpdateVehicleRequest;
use App\Http\Resources\App\VehicleResource;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VehicleController extends Controller
{
    public function __construct(
        protected VehicleService $vehicleService
    ) {}

    /**
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page') ?: null;

        $vehicles = $this->vehicleService->listForUser(
            (int) $request->user()->id,
            $perPage
        );

        $data = $perPage
            ? VehicleResource::collection($vehicles)->response()->getData(true)
            : VehicleResource::collection($vehicles);

        return $this->success(
            $data,
            'Veículos recuperados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param StoreVehicleRequest $request
     *
     * @return JsonResponse
     * @throws BusinessException
     * @throws VehicleConflictException
     */
    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $vehicle = $this->vehicleService->createForUser(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->success(
            new VehicleResource($vehicle),
            'Veículo cadastrado com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param Vehicle $vehicle
     *
     * @return JsonResponse
     */
    public function show(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        return $this->success(
            new VehicleResource($vehicle),
            'Veículo encontrado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param UpdateVehicleRequest $request
     * @param Vehicle $vehicle
     *
     * @return JsonResponse
     * @throws BusinessException
     */
    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $updatedVehicle = $this->vehicleService->update($vehicle, $request->validated());

        return $this->success(
            new VehicleResource($updatedVehicle),
            'Veículo atualizado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param Vehicle $vehicle
     *
     * @return JsonResponse
     */
    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('delete', $vehicle);

        $this->vehicleService->delete($vehicle);

        return $this->success(
            null,
            'Veículo removido com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param Vehicle $vehicle
     * @return JsonResponse
     */
    public function changePlateType(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        if (preg_match('/^[A-Z]{3}[0-9]{4}$/', $vehicle->plate)) {
            $map = ['0'=>'A', '1'=>'B', '2'=>'C', '3'=>'D', '4'=>'E', '5'=>'F', '6'=>'G', '7'=>'H', '8'=>'I', '9'=>'J'];

            $plate = $vehicle->plate;

            $plate[4] = $map[$plate[4]];

            $vehicle->plate = $plate;
            $vehicle->save();
        }

        return $this->success(
            null,
            'Formato de placa atualizado com sucesso',
        );
    }
}
