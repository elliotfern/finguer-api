<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Service\VerificadorPagoInterface;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;

final readonly class VerificarPagoRedsysUseCase
{
    public function __construct(
        private ReservaRepositoryInterface $reservaRepository,
        private VerificadorPagoInterface $verificadorPago,
    ) {}

    public function execute(string $localizador): VerificarPagoRedsysResult
    {
        $localizador = trim($localizador);

        if ('' === $localizador) {
            throw new \InvalidArgumentException('El localizador de la reserva es obligatorio.');
        }

        $reserva = $this->reservaRepository->findByLocalizador($localizador);

        if (null === $reserva) {
            throw ReservaNotFoundException::porLocalizador($localizador);
        }

        if (EstadoReserva::Pendiente !== $reserva->estado()) {
            return new VerificarPagoRedsysResult(
                estado: EstadoVerificacionPago::ReservaNoPendiente,
            );
        }

        $consulta = $this->verificadorPago->consultar($localizador);

        /*
         * Si Redsys confirma el pago, comprobamos que el importe
         * recibido coincide exactamente con el total de la reserva.
         */
        if (EstadoConsultaPago::Confirmado === $consulta->estado) {
            $importeRecibido = $consulta->importeCentimos;
            $totalReserva = $reserva->totalCalculado();

            if (
                null === $importeRecibido
                || null === $totalReserva
                || !is_finite($totalReserva)
                || $totalReserva < 0
            ) {
                return new VerificarPagoRedsysResult(
                    estado: EstadoVerificacionPago::Error,
                    consulta: $consulta,
                );
            }

            $importeEsperado = (int) round(
                $totalReserva * 100,
                0,
                PHP_ROUND_HALF_UP,
            );

            if ($importeRecibido !== $importeEsperado) {
                return new VerificarPagoRedsysResult(
                    estado: EstadoVerificacionPago::ImporteNoCoincide,
                    consulta: $consulta,
                );
            }
        }

        $estado = match ($consulta->estado) {
            EstadoConsultaPago::Confirmado => EstadoVerificacionPago::Confirmado,
            EstadoConsultaPago::NoConfirmado => EstadoVerificacionPago::NoConfirmado,
            EstadoConsultaPago::Error => EstadoVerificacionPago::Error,
        };

        return new VerificarPagoRedsysResult(
            estado: $estado,
            consulta: $consulta,
        );
    }
}
