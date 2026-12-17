<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Service\Security\Role;
use Shared\Tests\Unit\UnitTestCase;

class RoleTest extends UnitTestCase
{
    #[DataProvider('assignPrefixProvider')]
    public function testAssignPrefix(Role $role, string $expectedPrefix): void
    {
        self::assertSame($expectedPrefix, $role->assignPrefix());
    }

    /**
     * @return array<string, array{role: Role, expectedPrefix: string}>
     */
    public static function assignPrefixProvider(): array
    {
        return [
            'tenant admin' => ['role' => Role::TENANT_ADMIN, 'expectedPrefix' => 'role_tenant_admin'],
            'organisation admin' => ['role' => Role::ORGANISATION_ADMIN, 'expectedPrefix' => 'role_organisation_admin'],
            'dossier admin' => ['role' => Role::DOSSIER_ADMIN, 'expectedPrefix' => 'role_dossier_admin'],
            'view access' => ['role' => Role::VIEW_ACCESS, 'expectedPrefix' => 'role_view_access'],
            'content admin' => ['role' => Role::CONTENT_ADMIN, 'expectedPrefix' => 'role_content_admin'],
            'platform admin' => ['role' => Role::PLATFORM_ADMIN, 'expectedPrefix' => 'role_platform_admin'],
        ];
    }

    #[DataProvider('scopeProvider')]
    public function testIsOrganisationRoleAndIsSitewideRole(Role $role, bool $expectedOrganisationRole, bool $expectedSitewideRole): void
    {
        self::assertSame($expectedOrganisationRole, $role->isOrganisationRole());
        self::assertSame($expectedSitewideRole, $role->isSitewideRole());
    }

    /**
     * @return array<string, array{role: Role, expectedOrganisationRole: bool, expectedSitewideRole: bool}>
     */
    public static function scopeProvider(): array
    {
        return [
            'tenant admin' => ['role' => Role::TENANT_ADMIN, 'expectedOrganisationRole' => false, 'expectedSitewideRole' => true],
            'organisation admin' => ['role' => Role::ORGANISATION_ADMIN, 'expectedOrganisationRole' => true, 'expectedSitewideRole' => false],
            'dossier admin' => ['role' => Role::DOSSIER_ADMIN, 'expectedOrganisationRole' => true, 'expectedSitewideRole' => false],
            'view access' => ['role' => Role::VIEW_ACCESS, 'expectedOrganisationRole' => true, 'expectedSitewideRole' => false],
            'content admin' => ['role' => Role::CONTENT_ADMIN, 'expectedOrganisationRole' => false, 'expectedSitewideRole' => true],
            'platform admin' => ['role' => Role::PLATFORM_ADMIN, 'expectedOrganisationRole' => false, 'expectedSitewideRole' => true],
        ];
    }

    public function testOrganisationRoles(): void
    {
        self::assertSame([Role::ORGANISATION_ADMIN, Role::DOSSIER_ADMIN, Role::VIEW_ACCESS], Role::organisationRoles());
    }

    public function testSitewideRoles(): void
    {
        self::assertSame([Role::TENANT_ADMIN, Role::CONTENT_ADMIN, Role::PLATFORM_ADMIN], Role::sitewideRoles());
    }
}
