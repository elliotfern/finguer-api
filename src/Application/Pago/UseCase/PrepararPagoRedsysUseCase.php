<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Domain\Carrito\Repository\CarritoRepositoryInterface;
use App\Domain\Pago\Service\PasarelaPagoInterface;
use App\Domain\Reserva\Service\LocalizadorGeneratorInterface;

final readonly class PrepararPagoRedsysUseCase
{
    public function __construct(
        private CarritoRepositoryInterface $carritoRepository,
        private LocalizadorGeneratorInterface $localizadorGenerator,
        private PasarelaPagoInterface $pasarelaPago,
    ) {}

    public function execute(string $session): PrepararPagoResult
    {
        $session = trim($session);

        if ('' === $session) {
            throw new \InvalidArgumentException('MISSING_SESSION');
        }

        $carrito = $this->carritoRepository->findBySession($session);

        if (null === $carrito) {
            throw new \InvalidArgumentException('CARRITO_NOT_FOUND');
        }

        $importeConIva = $carrito->totalConIva();

        if (!is_finite($importeConIva) || $importeConIva <= 0) {
            throw new \InvalidArgumentException('IMPORTE_INVALIDO');
        }

        $localizador = $this->localizadorGenerator->generar();

        $params = $this->pasarelaPago->prepararPago(
            $localizador,
            $importeConIva,
        );

        return new PrepararPagoResult($params, $localizador);
    }
}
