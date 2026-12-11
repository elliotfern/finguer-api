<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoRegistroPago;
use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Repository\PagoRepositoryInterface;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;

final readonly class RegistrarCobroConfirmadoUseCase
{
    public function __construct(
        private ReservaRepositoryInterface $reservaRepository,
        private PagoRepositoryInterface $pagoRepository,
        private TransactionManagerInterface $transactionManager,
    ) {}

    public function execute(
        string $localizador,
        VerificarPagoRedsysResult $verificacion,
    ): RegistrarCobroConfirmadoResult {
        $localizador = trim($localizador);

        if ('' === $localizador) {
            throw new \InvalidArgumentException('El localizador de la reserva es obligatorio.');
        }

        $estadoVerificacion = match ($verificacion->estado) {
            EstadoVerificacionPago::Confirmado => null,
            EstadoVerificacionPago::NoConfirmado => EstadoRegistroPago::NoConfirmado,
            EstadoVerificacionPago::Error => EstadoRegistroPago::Error,
            EstadoVerificacionPago::ReservaNoPendiente => EstadoRegistroPago::ReservaNoPendiente,
            EstadoVerificacionPago::ImporteNoCoincide => EstadoRegistroPago::ImporteNoCoincide,
        };

        if (null !== $estadoVerificacion) {
            return new RegistrarCobroConfirmadoResult($estadoVerificacion);
        }

        $consulta = $verificacion->consulta;

        if (
            null === $consulta
            || EstadoConsultaPago::Confirmado !== $consulta->estado
            || '0000' !== $consulta->codigoRespuesta
            || null === $consulta->importeCentimos
        ) {
            return new RegistrarCobroConfirmadoResult(
                EstadoRegistroPago::Error,
            );
        }

        $this->transactionManager->beginTransaction();

        try {
            $reserva = $this->reservaRepository
                ->findByLocalizadorForUpdate($localizador);

            if (null === $reserva) {
                throw ReservaNotFoundException::porLocalizador($localizador);
            }

            if (EstadoReserva::Pendiente !== $reserva->estado()) {
                $this->transactionManager->commit();

                return new RegistrarCobroConfirmadoResult(
                    EstadoRegistroPago::ReservaNoPendiente,
                );
            }

            $reservaId = $reserva->id();
            $totalReserva = $reserva->totalCalculado();

            if (
                null === $reservaId
                || null === $totalReserva
                || !is_finite($totalReserva)
                || $totalReserva < 0
            ) {
                $this->transactionManager->commit();

                return new RegistrarCobroConfirmadoResult(
                    EstadoRegistroPago::Error,
                );
            }

            $importeEsperadoCentimos = (int) round(
                $totalReserva * 100,
                0,
                PHP_ROUND_HALF_UP,
            );

            if ($consulta->importeCentimos !== $importeEsperadoCentimos) {
                $this->transactionManager->commit();

                return new RegistrarCobroConfirmadoResult(
                    EstadoRegistroPago::ImporteNoCoincide,
                );
            }

            $importe = $importeEsperadoCentimos / 100;

            $this->pagoRepository->registrarCobroConfirmado(
                $reservaId,
                $localizador,
                $importe,
            );

            $this->reservaRepository->actualizarEstado(
                $reservaId,
                EstadoReserva::Pendiente,
                EstadoReserva::Pagada,
            );

            $this->transactionManager->commit();

            return new RegistrarCobroConfirmadoResult(
                EstadoRegistroPago::Registrado,
            );
        } catch (\Throwable $exception) {
            $this->transactionManager->rollBack();

            throw $exception;
        }
    }
}
