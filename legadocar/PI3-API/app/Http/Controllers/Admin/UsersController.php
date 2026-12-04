<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class UsersController extends Controller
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

        $users = QueryBuilder::for(User::role('client'))
            ->withCount('vehicles')
            ->allowedFilters(
                'name',
                'email',
                AllowedFilter::exact('document'),
                AllowedFilter::callback('include_deleted', function (Builder $query, mixed $value): void {
                    if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $query->withTrashed();
                    }
                }),
                'created_at',
                'updated_at',
            )
            ->allowedSorts('name', 'email', 'created_at', 'updated_at', 'vehicles_count')
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return $this->success(
            UserResource::collection($users)->response()->getData(true),
            'Usuários recuperados com sucesso.',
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
        $user = User::role('client')
            ->withTrashed()
            ->withCount('vehicles')
            ->with('vehicles:id,user_id,brand,model,plate,year,mileage')
            ->findOrFail($id);

        return $this->success(
            new UserResource($user),
            'Usuário recuperado com sucesso.',
            Response::HTTP_OK
        );
    }
}
