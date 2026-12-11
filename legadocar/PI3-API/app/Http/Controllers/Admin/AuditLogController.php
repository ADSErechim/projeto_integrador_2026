<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AuditLogController extends Controller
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

        $logs = QueryBuilder::for(AuditLog::class)
            ->with($this->auditRelations())
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::exact('event'),
                AllowedFilter::exact('auditable_id'),
                AllowedFilter::callback('entity_type', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('auditable_type', 'like', "%\\{$value}")
                            ->orWhere('auditable_type', $value);
                    });
                }),
                AllowedFilter::callback('date_from',
                    fn($query, $value) => $query->whereDate('created_at', '>=', $value)),
                AllowedFilter::callback('date_to',
                    fn($query, $value) => $query->whereDate('created_at', '<=', $value)),
            )
            ->allowedSorts('created_at', 'event', 'id')
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return $this->success(
            AuditLogResource::collection($logs)->response()->getData(true),
            'Logs de Auditoria carregados com sucesso',
        );
    }

    /**
     * @param AuditLog $auditLog
     *
     * @return JsonResponse
     */
    public function show(AuditLog $auditLog): JsonResponse
    {
        $auditLog->load($this->auditRelations());

        return $this->success(new AuditLogResource($auditLog), 'Log de Auditoria carregado com sucesso');
    }

    /**
     * @return array
     */
    private function auditRelations(): array
    {
        return [
            'user:id,name,email',
            'auditable' => function (MorphTo $morphTo) {
                $morphTo->constrain(
                    [
                        User::class => fn($query) => $query->withTrashed()->select('id', 'email'),
                    ]
                );
            },
        ];
    }
}
