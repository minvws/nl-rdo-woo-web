<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Form\Transformer;

use Admin\Form\Transformer\RoleTransformer;
use InvalidArgumentException;
use Shared\Service\Security\Role;
use Shared\Tests\Unit\UnitTestCase;
use ValueError;

class RoleTransformerTest extends UnitTestCase
{
    public function testTransformNullReturnsEmptyArray(): void
    {
        self::assertSame([], new RoleTransformer()->transform(null));
    }

    public function testTransformEmptyArrayReturnsEmptyArray(): void
    {
        self::assertSame([], new RoleTransformer()->transform([]));
    }

    public function testTransformRoleValues(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        self::assertSame(
            [$organisationRole, $sitewideRole],
            new RoleTransformer()->transform([$organisationRole->value, $sitewideRole->value]),
        );
    }

    public function testTransformWithUnknownRole(): void
    {
        $roleValue = $this->getFaker()->word();

        $this->expectException(ValueError::class);
        new RoleTransformer()->transform([$roleValue]);
    }

    public function testTransformThrowsOnNonArray(): void
    {
        $value = $this->getFaker()->word();

        $this->expectException(InvalidArgumentException::class);
        new RoleTransformer()->transform($value);
    }

    public function testTransformThrowsOnNonStringElements(): void
    {
        $value = $this->getFaker()->randomNumber();

        $this->expectException(InvalidArgumentException::class);
        new RoleTransformer()->transform([$value]);
    }

    public function testReverseTransformWithEmptyArray(): void
    {
        self::assertSame([], new RoleTransformer()->reverseTransform([]));
    }

    public function testReverseTransformRoles(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        self::assertSame(
            [$organisationRole->value, $sitewideRole->value],
            new RoleTransformer()->reverseTransform([$organisationRole, $sitewideRole]),
        );
    }

    public function testReverseTransformWithNonArray(): void
    {
        $value = $this->getFaker()->word();

        $this->expectException(InvalidArgumentException::class);
        new RoleTransformer()->reverseTransform($value);
    }

    public function testReverseTransformWithNonRoleElements(): void
    {
        $role = $this->getFaker()->randomEnum(Role::class);

        $this->expectException(InvalidArgumentException::class);
        new RoleTransformer()->reverseTransform([$role->value]);
    }
}
