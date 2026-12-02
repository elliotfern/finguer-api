<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Reserva;

use App\Domain\Reserva\Service\LocalizadorGeneratorInterface;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final class DbalLocalizadorGenerator implements LocalizadorGeneratorInterface
{
    private const TIMEZONE = 'Europe/Madrid';

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function generar(?\DateTimeInterface $fechaReserva = null): string
    {
        $timezone = new \DateTimeZone(self::TIMEZONE);

        $date = null !== $fechaReserva
            ? \DateTimeImmutable::createFromInterface($fechaReserva)->setTimezone($timezone)
            : new \DateTimeImmutable('now', $timezone);

        $prefix = $date->format('mdy');

        while (true) {
            $suffix = str_pad(
                (string) random_int(0, 9999),
                4,
                '0',
                STR_PAD_LEFT,
            );

            $localizador = $prefix.$suffix;

            $exists = $this->connection->fetchOne(
                sprintf(
                    'SELECT 1 FROM %s WHERE localizador = ? LIMIT 1',
                    Tables::PARKING_RESERVAS,
                ),
                [$localizador],
            );

            if (false === $exists) {
                return $localizador;
            }
        }
    }
}
