<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Response;

use Symfony\Component\HttpFoundation\JsonResponse;

final class ApiResponseFactory
{
    /**
     * @param array<string, mixed> $meta
     */
    public function success(
        string $message = '',
        mixed $data = null,
        array $meta = [],
        int $httpCode = 200,
    ): JsonResponse {
        return new JsonResponse([
            'success' => true,
            'message' => $message,
            'errors' => [],
            'meta' => $meta,
            'data' => $data,
        ], $httpCode);
    }

    /**
     * @param array<array-key, mixed> $errors
     */
    public function error(
        string $message = '',
        array $errors = [],
        int $httpCode = 400,
    ): JsonResponse {
        return new JsonResponse([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'meta' => [],
            'data' => null,
        ], $httpCode);
    }
}
