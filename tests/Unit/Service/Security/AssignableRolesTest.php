<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use Mockery;
use Shared\Service\Security\AssignableRoles;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Role;
use Shared\Tests\Unit\UnitTestCase;

class AssignableRolesTest extends UnitTestCase
{
    public function testGetRolesReturnsRolesWithAssignPermission(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);
        $authorizationMatrix->expects('isAuthorized')->with('role_tenant_admin', 'assign')->andReturnFalse();
        $authorizationMatrix->expects('isAuthorized')->with('role_organisation_admin', 'assign')->andReturnTrue();
        $authorizationMatrix->expects('isAuthorized')->with('role_dossier_admin', 'assign')->andReturnTrue();
        $authorizationMatrix->expects('isAuthorized')->with('role_view_access', 'assign')->andReturnTrue();
        $authorizationMatrix->expects('isAuthorized')->with('role_content_admin', 'assign')->andReturnFalse();
        $authorizationMatrix->expects('isAuthorized')->with('role_platform_admin', 'assign')->andReturnFalse();

        $assignableRoles = new AssignableRoles($authorizationMatrix);

        self::assertSame(
            [Role::ORGANISATION_ADMIN->value, Role::DOSSIER_ADMIN->value, Role::VIEW_ACCESS->value],
            $assignableRoles->getRoles(),
        );
    }

    public function testGetRolesReturnsEmptyListWithoutAssignPermission(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);
        $authorizationMatrix->expects('isAuthorized')->times(6)->andReturnFalse();

        $assignableRoles = new AssignableRoles($authorizationMatrix);

        self::assertSame([], $assignableRoles->getRoles());
    }
}
