<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Usuario\ValueObject;

use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\ValueObjects\UsuarioListCriteria;
use PHPUnit\Framework\TestCase;

final class UsuarioListCriteriaTest extends TestCase
{
    public function testDefaultsWhenNoParams(): void
    {
        $criteria = UsuarioListCriteria::fromRequest([]);

        $this->assertSame(50, $criteria->limit);
        $this->assertSame(0, $criteria->offset);
        $this->assertSame('', $criteria->q);
        $this->assertNull($criteria->role);
    }

    public function testLimitIsClampedToMax200(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['limit' => 500]);
        $this->assertSame(200, $criteria->limit);
    }

    public function testLimitBelowOneFallsBackToDefault(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['limit' => 0]);
        $this->assertSame(50, $criteria->limit);

        $criteria = UsuarioListCriteria::fromRequest(['limit' => -10]);
        $this->assertSame(50, $criteria->limit);
    }

    public function testOffsetCannotBeNegative(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['offset' => -5]);
        $this->assertSame(0, $criteria->offset);
    }

    public function testQIsTrimmed(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['q' => '  maria  ']);
        $this->assertSame('maria', $criteria->q);
    }

    public function testValidRoleIsParsedToEnum(): void
    {
        $criteria = UsuarioListCriteria::fromRequest([
            'role' => 'cliente_anual',
        ]);
        $this->assertSame(Rol::ClienteAnual, $criteria->role);
    }

    public function testInvalidRoleFallsBackToNull(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['role' => 'superadmin']);
        $this->assertNull($criteria->role);
    }

    public function testEmptyRoleIsNull(): void
    {
        $criteria = UsuarioListCriteria::fromRequest(['role' => '']);
        $this->assertNull($criteria->role);
    }
}
