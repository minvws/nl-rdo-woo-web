<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use Shared\Service\Security\Role;
use Shared\Service\Security\RoleCollection;
use Shared\Tests\Unit\UnitTestCase;

final class RoleCollectionTest extends UnitTestCase
{
    public function testToArray(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        $roles = new RoleCollection($organisationRole, $sitewideRole);

        self::assertSame([$organisationRole, $sitewideRole], $roles->toArray());
    }

    public function testHasOrganisationRole(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        $roles = new RoleCollection($sitewideRole, $organisationRole);

        self::assertTrue($roles->hasOrganisationRole());
    }

    public function testHasOrganisationWithoutAny(): void
    {
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        $roles = new RoleCollection($sitewideRole);

        self::assertFalse($roles->hasOrganisationRole());
    }

    public function testHasSitewideRole(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());
        $sitewideRole = $this->getFaker()->randomEnum(Role::sitewideRoles());

        $roles = new RoleCollection($organisationRole, $sitewideRole);

        self::assertTrue($roles->hasSitewideRole());
    }

    public function testHasSitewideRoleWithoutAny(): void
    {
        $organisationRole = $this->getFaker()->randomEnum(Role::organisationRoles());

        $roles = new RoleCollection($organisationRole);

        self::assertFalse($roles->hasSitewideRole());
    }
}
