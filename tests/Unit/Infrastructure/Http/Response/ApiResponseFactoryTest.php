<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\Response;

use App\Infrastructure\Http\Response\ApiResponseFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ApiResponseFactoryTest extends TestCase
{
    private ApiResponseFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new ApiResponseFactory();
    }

    public function testSuccessReturnsExpectedJsonResponse(): void
    {
        $response = $this->factory->success(
            'Datos obtenidos correctamente.',
            ['id' => 123],
            ['page' => 1],
            200
        );

        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame(200, $response->getStatusCode());

        self::assertSame([
            'success' => true,
            'message' => 'Datos obtenidos correctamente.',
            'errors' => [],
            'meta' => ['page' => 1],
            'data' => ['id' => 123],
        ], json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        ));
    }

    public function testSuccessUsesDefaultValues(): void
    {
        $response = $this->factory->success();

        self::assertSame(200, $response->getStatusCode());

        self::assertSame([
            'success' => true,
            'message' => '',
            'errors' => [],
            'meta' => [],
            'data' => null,
        ], json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        ));
    }

    public function testErrorReturnsExpectedJsonResponse(): void
    {
        $errors = [
            'email' => 'El correo electrónico no es válido.',
        ];

        $response = $this->factory->error(
            'Hay errores de validación.',
            $errors,
            422
        );

        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame(422, $response->getStatusCode());

        self::assertSame([
            'success' => false,
            'message' => 'Hay errores de validación.',
            'errors' => $errors,
            'meta' => [],
            'data' => null,
        ], json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        ));
    }

    public function testErrorUsesDefaultValues(): void
    {
        $response = $this->factory->error();

        self::assertSame(400, $response->getStatusCode());

        self::assertSame([
            'success' => false,
            'message' => '',
            'errors' => [],
            'meta' => [],
            'data' => null,
        ], json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        ));
    }
}
