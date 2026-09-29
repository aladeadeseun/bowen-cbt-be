<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = [],
        ?string $message = null,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $status);
    }

    public static function paginated(
        LengthAwarePaginator $paginator,
        ?string $message = null
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'data' => [
                'item_list' => $paginator->items(),

                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'number_per_page' => $paginator->perPage(),

                    'has_previous' => $paginator->currentPage() > 1,
                    'previous' => $paginator->currentPage() > 1
                        ? $paginator->currentPage() - 1
                        : 0,

                    'has_next' => $paginator->hasMorePages(),
                    'next' => $paginator->hasMorePages()
                        ? $paginator->currentPage() + 1
                        : $paginator->currentPage() + 1,

                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'message' => $message,
        ]);
    }

    public static function created(
        mixed $data = [],
        ?string $message = 'Created successfully.'
    ): JsonResponse {
        return self::success($data, $message, 201);
    }

    public static function deleted(
        ?string $message = 'Deleted successfully.'
    ): JsonResponse {
        return self::success(null, $message);
    }
}