<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceTypeRequest;
use App\Http\Requests\Admin\UpdateServiceTypeRequest;
use App\Http\Resources\Admin\ServiceTypeResource;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class ServiceTypeController extends Controller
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

        $serviceTypes = QueryBuilder::for(ServiceType::class)
            ->allowedFilters('name', 'description', 'identifier', 'is_active')
            ->allowedSorts('name', 'identifier', 'created_at', 'updated_at')
            ->paginate($perPage);

        return $this->success(
            ServiceTypeResource::collection($serviceTypes)->response()->getData(true),
            'Tipos de serviço recuperados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param StoreServiceTypeRequest $request
     *
     * @return JsonResponse
     */
    public function store(StoreServiceTypeRequest $request): JsonResponse
    {
        $serviceType = ServiceType::create($request->validated());

        return $this->success(
            new ServiceTypeResource($serviceType),
            'Tipo de serviço criado com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     */
    public function show(ServiceType $serviceType): JsonResponse
    {
        return $this->success(
            new ServiceTypeResource($serviceType),
            'Tipo de serviço encontrado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param UpdateServiceTypeRequest $request
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     */
    public function update(UpdateServiceTypeRequest $request, ServiceType $serviceType): JsonResponse
    {
        $payload = array_filter($request->validated(), fn($value) => !is_null($value));

        $serviceType->update($payload);

        return $this->success(
            new ServiceTypeResource($serviceType),
            'Tipo de serviço atualizado com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     */
    public function destroy(ServiceType $serviceType): JsonResponse
    {
        $serviceType->delete();

        return $this->success(
            null,
            'Tipo de serviço excluído com sucesso',
            Response::HTTP_OK
        );
    }
}
