<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BatchStoreServiceTypeFieldRequest;
use App\Http\Requests\Admin\BatchUpdateServiceTypeFieldRequest;
use App\Http\Resources\App\ServiceTypeFieldResource;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ServiceTypeFieldController extends Controller
{
    /**
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     */
    public function index(ServiceType $serviceType): JsonResponse
    {
        $fields = $serviceType->fields()
            ->orderBy('order', 'asc')
            ->get();

        return $this->success(
            ServiceTypeFieldResource::collection($fields),
            'Campos do tipo de serviço recuperados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param BatchStoreServiceTypeFieldRequest $request
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function batchStore(BatchStoreServiceTypeFieldRequest $request, ServiceType $serviceType): JsonResponse
    {
        $createdFields = DB::transaction(function () use ($serviceType, $request) {
            $fieldsData = $request->validated('fields');
            $inserted = [];

            foreach ($fieldsData as $index => $fieldData) {
                $fieldData['order'] = $fieldData['order'] ?? $index;
                $inserted[] = $serviceType->fields()->create($fieldData);
            }

            return $inserted;
        });

        return $this->success(
            ServiceTypeFieldResource::collection($createdFields),
            'Campos criados com sucesso',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param BatchUpdateServiceTypeFieldRequest $request
     * @param ServiceType $serviceType
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function batchUpdate(BatchUpdateServiceTypeFieldRequest $request, ServiceType $serviceType): JsonResponse
    {
        $updatedFields = DB::transaction(function () use ($serviceType, $request) {
            $updated = [];

            foreach ($request->validated('fields') as $fieldData) {
                $field = $serviceType->fields()->findOrFail($fieldData['id']);
                $field->update($fieldData);
                $updated[] = $field;
            }

            return $updated;
        });

        return $this->success(
            ServiceTypeFieldResource::collection($updatedFields),
            'Campos atualizados com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param ServiceType $serviceType
     * @param int $field
     *
     * @return JsonResponse
     */
    public function enable(ServiceType $serviceType, int $field): JsonResponse
    {
        return $this->toggleFieldStatus($serviceType, $field, true);
    }

    /**
     * @param ServiceType $serviceType
     * @param int $field
     *
     * @return JsonResponse
     */
    public function disable(ServiceType $serviceType, int $field): JsonResponse
    {
        return $this->toggleFieldStatus($serviceType, $field, false);
    }

    /**
     * @param ServiceType $serviceType
     * @param int $fieldId
     * @param bool $status
     *
     * @return JsonResponse
     */
    private function toggleFieldStatus(ServiceType $serviceType, int $fieldId, bool $status): JsonResponse
    {
        $field = $serviceType->fields()->findOrFail($fieldId);
        $field->update(['is_active' => $status]);

        $message = $status ? 'Campo ativado com sucesso' : 'Campo desativado com sucesso';

        return $this->success(
            new ServiceTypeFieldResource($field),
            $message,
            Response::HTTP_OK
        );
    }
}
