<?php

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;

/**
 * Shapes every API payload into the project's standard envelope:
 *
 *   success: { "success": true,  "message": "...", "data": {...} }
 *   error:   { "success": false, "message": "...", "errors": {...} }
 *
 * `data` may be an array, an API Resource, or a Resource collection — each
 * implements JsonSerializable, so it is serialized inline (no double "data"
 * wrapping). Paginated data is passed through `respondPaginated()` which also
 * emits a top-level `meta` block.
 */
trait ApiResponse
{
    protected function respondOk(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    protected function respondCreated(mixed $data = null, string $message = 'Created.'): JsonResponse
    {
        return $this->respondOk($data, $message, 201);
    }

    protected function respondNoContent(string $message = 'Done.'): JsonResponse
    {
        return $this->respondOk(null, $message, 200);
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator  $paginator
     */
    protected function respondPaginated($paginator, mixed $data = null, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data ?? $paginator->items(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
    }

    protected function respondError(string $message, mixed $errors = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}
