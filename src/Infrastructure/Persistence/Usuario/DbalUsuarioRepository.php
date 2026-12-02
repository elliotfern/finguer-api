<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Usuario;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\DireccionPostal;
use App\Domain\Usuario\ValueObjects\Nif;
use App\Domain\Usuario\ValueObjects\NombreCompleto;
use App\Domain\Usuario\ValueObjects\Telefono;
use App\Domain\Usuario\ValueObjects\UsuarioListado;
use App\Domain\Usuario\ValueObjects\UsuarioListCriteria;
use App\Domain\Usuario\ValueObjects\UsuarioResumen;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final class DbalUsuarioRepository implements UsuarioRepositoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findByUuid(UsuarioUuid $uuid): ?Usuario
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    uuid,
                    email,
                    estado,
                    password,
                    tipo_rol,
                    locale,
                    created_at,
                    updated_at
                FROM %s
                WHERE uuid = :uuid
                LIMIT 1
                SQL,
            Tables::USUARIOS,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['uuid' => $uuid->toBytes()],
        );

        return false === $row ? null : $this->mapToUsuario($row);
    }

    public function findByEmail(Email $email): ?Usuario
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    uuid,
                    email,
                    estado,
                    password,
                    tipo_rol,
                    locale,
                    created_at,
                    updated_at
                FROM %s
                WHERE email = :email
                LIMIT 1
                SQL,
            Tables::USUARIOS,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['email' => $email->value()],
        );

        return false === $row ? null : $this->mapToUsuario($row);
    }

    public function findPerfilByUuid(UsuarioUuid $uuid): ?Perfil
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    usuario_uuid,
                    nombre,
                    telefono,
                    empresa,
                    nif,
                    direccion,
                    ciudad,
                    codigo_postal,
                    pais
                FROM %s
                WHERE usuario_uuid = :uuid
                LIMIT 1
                SQL,
            Tables::USUARIOS_PERFIL,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['uuid' => $uuid->toBytes()],
        );

        return false === $row ? null : $this->mapToPerfil($row);
    }

    public function save(Usuario $usuario): void
    {
        $createdAt = $usuario->createdAt();

        if (null === $createdAt) {
            throw new \LogicException('No se puede guardar un usuario sin fecha de creación.');
        }

        $sql = sprintf(
            <<<'SQL'
                INSERT INTO %s (
                    uuid,
                    email,
                    estado,
                    password,
                    tipo_rol,
                    locale,
                    created_at,
                    updated_at
                )
                VALUES (
                    :uuid,
                    :email,
                    :estado,
                    NULL,
                    :tipo_rol,
                    :locale,
                    :created_at,
                    :updated_at
                )
                ON DUPLICATE KEY UPDATE
                    email = VALUES(email),
                    estado = VALUES(estado),
                    password = NULL,
                    tipo_rol = VALUES(tipo_rol),
                    locale = VALUES(locale),
                    updated_at = VALUES(updated_at)
                SQL,
            Tables::USUARIOS,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'uuid' => $usuario->uuid()->toBytes(),
                'email' => $usuario->email()->value(),
                'estado' => $usuario->estado()->value,
                'tipo_rol' => $usuario->rol()->value,
                'locale' => $usuario->locale()->value,
                'created_at' => $createdAt->format('Y-m-d H:i:s'),
                'updated_at' => $usuario->updatedAt()?->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function update(Usuario $usuario): void
    {
        $sql = sprintf(
            <<<'SQL'
            UPDATE %s
            SET
                email = :email,
                estado = :estado,
                password = :password,
                tipo_rol = :tipo_rol,
                locale = :locale,
                updated_at = :updated_at
            WHERE uuid = :uuid
            SQL,
            Tables::USUARIOS,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'uuid' => $usuario->uuid()->toBytes(),
                'email' => $usuario->email()->value(),
                'estado' => $usuario->estado()->value,
                'password' => $usuario->passwordHash(),
                'tipo_rol' => $usuario->rol()->value,
                'locale' => $usuario->locale()->value,
                'updated_at' => $usuario->updatedAt()?->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function savePerfil(Perfil $perfil): void
    {
        $direccion = $perfil->direccion();

        $sql = sprintf(
            <<<'SQL'
                INSERT INTO %s (
                    usuario_uuid,
                    nombre,
                    telefono,
                    empresa,
                    nif,
                    direccion,
                    ciudad,
                    codigo_postal,
                    pais
                )
                VALUES (
                    :usuario_uuid,
                    :nombre,
                    :telefono,
                    :empresa,
                    :nif,
                    :direccion,
                    :ciudad,
                    :codigo_postal,
                    :pais
                )
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    telefono = VALUES(telefono),
                    empresa = VALUES(empresa),
                    nif = VALUES(nif),
                    direccion = VALUES(direccion),
                    ciudad = VALUES(ciudad),
                    codigo_postal = VALUES(codigo_postal),
                    pais = VALUES(pais)
                SQL,
            Tables::USUARIOS_PERFIL,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'usuario_uuid' => $perfil->usuarioUuid()->toBytes(),
                'nombre' => $perfil->nombre()->value(),
                'telefono' => $perfil->telefono()?->value(),
                'empresa' => $perfil->empresa(),
                'nif' => $perfil->nif()?->value(),
                'direccion' => $direccion->direccion(),
                'ciudad' => $direccion->ciudad(),
                'codigo_postal' => $direccion->codigoPostal(),
                'pais' => $direccion->pais(),
            ],
        );
    }

    public function existsEmail(Email $email): bool
    {
        $sql = sprintf(
            'SELECT 1 FROM %s WHERE email = :email LIMIT 1',
            Tables::USUARIOS,
        );

        return false !== $this->connection->fetchOne(
            $sql,
            ['email' => $email->value()],
        );
    }

    public function findByCriteria(
        UsuarioListCriteria $criteria,
    ): UsuarioListado {
        $conditions = [];
        $parameters = [];

        if (null !== $criteria->role) {
            $conditions[] = 'u.tipo_rol = :role';
            $parameters['role'] = $criteria->role->value;
        }

        if ('' !== $criteria->q) {
            $conditions[] = <<<'SQL'
                (
                    p.nombre LIKE :search
                    OR u.email LIKE :search
                    OR p.telefono LIKE :search
                )
                SQL;

            $parameters['search'] = '%'.$criteria->q.'%';
        }

        $where = [] !== $conditions
            ? ' WHERE '.implode(' AND ', $conditions)
            : '';

        $countSql = sprintf(
            <<<'SQL'
                SELECT COUNT(*)
                FROM %s u
                LEFT JOIN %s p ON p.usuario_uuid = u.uuid
                %s
                SQL,
            Tables::USUARIOS,
            Tables::USUARIOS_PERFIL,
            $where,
        );

        $total = (int) $this->connection->fetchOne(
            $countSql,
            $parameters,
        );

        $listSql = sprintf(
            <<<'SQL'
                SELECT
                    u.uuid,
                    COALESCE(p.nombre, '') AS nombre,
                    u.email,
                    COALESCE(p.telefono, '') AS telefono,
                    u.tipo_rol,
                    u.created_at
                FROM %s u
                LEFT JOIN %s p ON p.usuario_uuid = u.uuid
                %s
                ORDER BY u.created_at DESC
                LIMIT :limit OFFSET :offset
                SQL,
            Tables::USUARIOS,
            Tables::USUARIOS_PERFIL,
            $where,
        );

        $rows = $this->connection->fetchAllAssociative(
            $listSql,
            [
                ...$parameters,
                'limit' => $criteria->limit,
                'offset' => $criteria->offset,
            ],
            [
                'limit' => ParameterType::INTEGER,
                'offset' => ParameterType::INTEGER,
            ],
        );

        $items = [];

        foreach ($rows as $row) {
            $items[] = new UsuarioResumen(
                uuid: UsuarioUuid::fromBytes($row['uuid']),
                nombre: (string) $row['nombre'],
                email: (string) $row['email'],
                telefono: (string) $row['telefono'],
                rol: Rol::from($row['tipo_rol']),
                createdAt: null !== $row['created_at']
                    ? new \DateTimeImmutable((string) $row['created_at'])
                    : null,
            );
        }

        return new UsuarioListado($items, $total);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapToUsuario(array $row): Usuario
    {
        return Usuario::fromDatabase(
            uuid: UsuarioUuid::fromBytes($row['uuid']),
            email: Email::fromString((string) $row['email']),
            estado: UsuarioEstado::from($row['estado']),
            rol: Rol::from($row['tipo_rol']),
            locale: Locale::from($row['locale']),
            password: null !== $row['password']
                ? (string) $row['password']
                : null,
            createdAt: null !== $row['created_at']
                ? new \DateTimeImmutable((string) $row['created_at'])
                : null,
            updatedAt: null !== $row['updated_at']
                ? new \DateTimeImmutable((string) $row['updated_at'])
                : null,
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapToPerfil(array $row): Perfil
    {
        $telefono = null !== $row['telefono']
            ? Telefono::fromString((string) $row['telefono'])
            : null;

        $nif = null !== $row['nif']
            ? Nif::fromString((string) $row['nif'])
            : null;

        return Perfil::fromDatabase(
            usuarioUuid: UsuarioUuid::fromBytes($row['usuario_uuid']),
            nombre: NombreCompleto::fromString((string) $row['nombre']),
            telefono: $telefono,
            nif: $nif,
            empresa: null !== $row['empresa']
                ? (string) $row['empresa']
                : null,
            direccion: DireccionPostal::create(
                null !== $row['direccion'] ? (string) $row['direccion'] : null,
                null !== $row['ciudad'] ? (string) $row['ciudad'] : null,
                null !== $row['codigo_postal'] ? (string) $row['codigo_postal'] : null,
                (string) ($row['pais'] ?? 'España'),
            ),
        );
    }

    public function crearConPerfil(Usuario $usuario, Perfil $perfil): void
    {
        $createdAt = $usuario->createdAt();

        if (null === $createdAt) {
            throw new \LogicException('No se puede guardar un usuario sin fecha de creación.');
        }

        if ($usuario->uuid()->toBytes() !== $perfil->usuarioUuid()->toBytes()) {
            throw new \LogicException('El UUID del usuario y del perfil no coincide.');
        }

        $yaEnTransaccion = $this->connection->isTransactionActive();

        if (!$yaEnTransaccion) {
            $this->connection->beginTransaction();
        }

        try {
            $sqlUsuario = sprintf(
                <<<'SQL'
                INSERT INTO %s (
                    uuid,
                    email,
                    estado,
                    password,
                    tipo_rol,
                    locale,
                    created_at,
                    updated_at
                )
                VALUES (
                    :uuid,
                    :email,
                    :estado,
                    NULL,
                    :tipo_rol,
                    :locale,
                    :created_at,
                    :updated_at
                )
                SQL,
                Tables::USUARIOS,
            );

            $this->connection->executeStatement(
                $sqlUsuario,
                [
                    'uuid' => $usuario->uuid()->toBytes(),
                    'email' => $usuario->email()->value(),
                    'estado' => $usuario->estado()->value,
                    'tipo_rol' => $usuario->rol()->value,
                    'locale' => $usuario->locale()->value,
                    'created_at' => $createdAt->format('Y-m-d H:i:s'),
                    'updated_at' => $usuario->updatedAt()?->format('Y-m-d H:i:s'),
                ],
            );

            $direccion = $perfil->direccion();

            $sqlPerfil = sprintf(
                <<<'SQL'
                INSERT INTO %s (
                    usuario_uuid,
                    nombre,
                    telefono,
                    empresa,
                    nif,
                    direccion,
                    ciudad,
                    codigo_postal,
                    pais
                )
                VALUES (
                    :usuario_uuid,
                    :nombre,
                    :telefono,
                    :empresa,
                    :nif,
                    :direccion,
                    :ciudad,
                    :codigo_postal,
                    :pais
                )
                SQL,
                Tables::USUARIOS_PERFIL,
            );

            $this->connection->executeStatement(
                $sqlPerfil,
                [
                    'usuario_uuid' => $perfil->usuarioUuid()->toBytes(),
                    'nombre' => $perfil->nombre()->value(),
                    'telefono' => $perfil->telefono()?->value(),
                    'empresa' => $perfil->empresa(),
                    'nif' => $perfil->nif()?->value(),
                    'direccion' => $direccion->direccion(),
                    'ciudad' => $direccion->ciudad(),
                    'codigo_postal' => $direccion->codigoPostal(),
                    'pais' => $direccion->pais(),
                ],
            );

            if (!$yaEnTransaccion) {
                $this->connection->commit();
            }
        } catch (\Throwable $exception) {
            if (!$yaEnTransaccion && $this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }
}
