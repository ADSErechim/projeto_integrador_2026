<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Resources\App\ServiceTypeFieldResource;
use App\Http\Resources\App\ServiceTypeResource;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class ServiceTypeController extends Controller
{
    /**
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $serviceTypes = QueryBuilder::for(ServiceType::where('is_active', true))
            ->allowedFilters('description', 'identifier')
            ->paginate();

        return $this->success(
            ServiceTypeResource::collection($serviceTypes)->response()->getData(true),
            'Tipos de serviço recuperados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param string $identifier
     *
     * @return JsonResponse
     */
    public function fields(string $identifier): JsonResponse
    {
        $serviceType = ServiceType::where('identifier', $identifier)
            ->where('is_active', true)
            ->firstOrFail();

        $fields = $serviceType->fields()
            ->where('is_active', true)
            ->orderBy('order', 'asc')
            ->get();

        return $this->success(
            ServiceTypeFieldResource::collection($fields),
            'Campos do tipo de serviço recuperados com sucesso',
            Response::HTTP_OK
        );
    }
}
