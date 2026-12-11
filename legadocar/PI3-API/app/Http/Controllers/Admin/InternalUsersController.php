<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CannotDeleteAdminException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInternalUserRequest;
use App\Http\Requests\Admin\UpdateInternalUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class InternalUsersController extends Controller
{
    private const int MAX_PAGE_SIZE = 15;

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', self::MAX_PAGE_SIZE), self::MAX_PAGE_SIZE));

        $users = QueryBuilder::for(User::role('admin'))
            ->allowedFilters('name', 'email', 'created_at', 'updated_at')
            ->allowedSorts('name', 'email', 'created_at', 'updated_at')
            ->paginate($perPage);

        return $this->success(
            UserResource::collection($users)->response()->getData(true),
            'Usuários recuperados com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @throws Throwable
     */
    public function store(StoreInternalUserRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create(
                [
                    ...$request->validated(),
                    'document_type'     => 'CPF',
                    'terms_accepted_at' => now(),
                ]
            );

            $user->assignRole('admin');

            return $user;
        });

        return $this->success(
            ['user' => new UserResource($user)],
            'Usuário interno criado com sucesso.',
            Response::HTTP_CREATED
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->findAdmin($id);

        return $this->success(
            new UserResource($user),
            'Usuário interno recuperado com sucesso.',
            Response::HTTP_OK
        );
    }

    public function update(UpdateInternalUserRequest $request, int $id): JsonResponse
    {
        $user = $this->findAdmin($id);

        // Remove apenas chaves nulas sem engolir booleanos (false) ou zero (0)
        $payload = array_filter($request->validated(), fn($value) => !is_null($value));

        $user->update($payload);

        return $this->success(
            new UserResource($user),
            'Usuário interno atualizado com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @throws CannotDeleteAdminException
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $this->findAdmin($id);

        if ($user->document === '00000000000') {
            throw CannotDeleteAdminException::isRoot();
        }

        if ($user->id === $request->user()?->id) {
            throw CannotDeleteAdminException::isSelf();
        }

        $user->delete();

        return $this->success(
            null,
            'Usuário interno excluído com sucesso',
            Response::HTTP_OK
        );
    }

    /**
     * @param int $id
     *
     * @return User
     */
    private function findAdmin(int $id): User
    {
        return User::role('admin')->findOrFail($id);
    }
}
