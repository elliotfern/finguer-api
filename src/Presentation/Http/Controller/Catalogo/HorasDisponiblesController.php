<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Catalogo;

use App\Application\Catalogo\DTO\ObtenerHorasDisponiblesDTO;
use App\Application\Catalogo\UseCase\ObtenerHorasDisponibles;
use App\Domain\Catalogo\Rules\HorariosReserva;
use App\Domain\Catalogo\Rules\ReglasReserva;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final class HorasDisponiblesController
{
    public function __construct(
        private readonly ObtenerHorasDisponibles $obtenerHoras,
        private readonly ApiResponseFactory $responseFactory,
    ) {
    }

    #[Route(
        '/api/catalogo/get/horas-disponibles',
        name: 'api_catalogo_horas_disponibles',
        methods: ['GET'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $tipoReserva = strtoupper(
            trim((string) $request->query->get('tipoReserva', '')),
        );

        $fechaStr = trim(
            (string) $request->query->get('fecha', ''),
        );

        if ('' === $tipoReserva) {
            throw new InvalidArgumentException(
                'Falta el parámetro tipoReserva.',
            );
        }

        if (!in_array(
            $tipoReserva,
            [
                HorariosReserva::TIPO_FINGUER_CLASS,
                HorariosReserva::TIPO_GOLD_CLASS,
            ],
            true,
        )) {
            throw new InvalidArgumentException(
                sprintf('Tipo de reserva no válido: %s', $tipoReserva),
            );
        }

        if ('' === $fechaStr) {
            throw new InvalidArgumentException(
                'Falta el parámetro fecha.',
            );
        }

        try {
            $fecha = new DateTimeImmutable(
                $fechaStr,
                new DateTimeZone(ReglasReserva::TIMEZONE),
            );
        } catch (Throwable) {
            throw new InvalidArgumentException(
                'Formato de fecha no válido. Utiliza YYYY-MM-DD.',
            );
        }

        $fechaNormalizada = $fecha->format('Y-m-d');

        $dto = new ObtenerHorasDisponiblesDTO(
            tipoReserva: $tipoReserva,
            fecha: $fechaNormalizada,
        );

        $horas = $this->obtenerHoras->execute($dto);

        return $this->responseFactory->success(
            ApiMessages::success('get'),
            [
                'tipoReserva' => $tipoReserva,
                'fecha' => $fechaNormalizada,
                'horas' => $horas,
                'avisoHorarioEspecial' => HorariosReserva::esVisperaNavidad(
                    $fecha,
                ),
            ],
        );
    }
}
