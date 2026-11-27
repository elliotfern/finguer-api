<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Catalogo;

use App\Domain\Catalogo\Entity\Servicio;
use App\Domain\Catalogo\Repository\ServicioRepositoryInterface;
use App\Domain\Catalogo\ValueObjects\CodigoServicio;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final class DbalServicioRepository implements ServicioRepositoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function findByCodigo(CodigoServicio $codigo): ?Servicio
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    codigo,
                    nombre,
                    descripcion,
                    tipo,
                    iva_percent,
                    precio_base,
                    dias_incluidos,
                    min_con_iva,
                    extra_dia_con_iva,
                    modo_precio,
                    seg_umbral_con_iva,
                    seg_min_con_iva,
                    seg_factor,
                    activo
                FROM %s
                WHERE codigo = :codigo
                    AND activo = 1
                LIMIT 1
                SQL,
            Tables::SERVICIOS_CATALOGO
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            [
                'codigo' => $codigo->value(),
            ]
        );

        return false !== $row ? Servicio::fromDatabase($row) : null;
    }

    /**
     * @return list<Servicio>
     */
    public function findAllActivos(): array
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    codigo,
                    nombre,
                    descripcion,
                    tipo,
                    iva_percent,
                    precio_base,
                    dias_incluidos,
                    min_con_iva,
                    extra_dia_con_iva,
                    modo_precio,
                    seg_umbral_con_iva,
                    seg_min_con_iva,
                    seg_factor,
                    activo
                FROM %s
                WHERE activo = 1
                ORDER BY id ASC
                SQL,
            Tables::SERVICIOS_CATALOGO
        );

        $rows = $this->connection->fetchAllAssociative($sql);

        return array_map(
            static fn (array $row): Servicio => Servicio::fromDatabase($row),
            $rows
        );
    }

    /**
     * @return list<Servicio>
     */
    public function findByTipo(string $tipo): array
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    codigo,
                    nombre,
                    descripcion,
                    tipo,
                    iva_percent,
                    precio_base,
                    dias_incluidos,
                    min_con_iva,
                    extra_dia_con_iva,
                    modo_precio,
                    seg_umbral_con_iva,
                    seg_min_con_iva,
                    seg_factor,
                    activo
                FROM %s
                WHERE tipo = :tipo
                    AND activo = 1
                ORDER BY id ASC
                SQL,
            Tables::SERVICIOS_CATALOGO
        );

        $rows = $this->connection->fetchAllAssociative(
            $sql,
            [
                'tipo' => $tipo,
            ]
        );

        return array_map(
            static fn (array $row): Servicio => Servicio::fromDatabase($row),
            $rows
        );
    }
}
