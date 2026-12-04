<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\Resources\Json\ResourceCollection;

trait ApiResponser
{
    /**
     * @param $data
     * @param string|null $message
     * @param int $code
     *
     * @return JsonResponse
     */
    protected function success($data, string|null $message = null, int $code = 200): JsonResponse
    {
        if (
            $data instanceof ResourceCollection
            && ($data->resource instanceof Paginator || $data->resource instanceof CursorPaginator)
        ) {
            $paginated = $data->response()->getData(true);

            return response()->json(
                [
                    'status'  => 'success',
                    'message' => $message,
                    'data'    => $paginated['data'],
                    'links'   => $paginated['links'] ?? null,
                    'meta'    => $paginated['meta'] ?? null,
                ],
                $code
            );
        }

        return response()->json(
            [
                'status'  => 'success',
                'message' => $message,
                'data'    => $data ?? []
            ],
            $code
        );
    }

    /**
     * @param string $message
     * @param int $code
     * @param null $errors
     *
     * @return JsonResponse
     */
    protected function error(string $message, int $code, $errors = null): JsonResponse
    {
        return response()->json(
            [
                'status'  => 'error',
                'message' => $message,
                'errors'  => $errors ?? []
            ],
            $code
        );
    }
}
