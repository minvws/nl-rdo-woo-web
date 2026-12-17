<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security\ViewModel;

use Carbon\CarbonImmutable;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\LoginActivity\LoginActivity;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\ViewModel\UserViewFactory;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class UserViewFactoryTest extends UnitTestCase
{
    private UserViewFactory $factory;

    protected function setUp(): void
    {
        $translator = new class implements TranslatorInterface {
            /**
             * @param array<string, mixed> $parameters
             */
            public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return 'translated:' . $id;
            }

            public function getLocale(): string
            {
                return 'nl';
            }
        };

        $this->factory = new UserViewFactory($translator);
    }

    public function testMakeSplitsRolesIntoOrganisationAndSitewideRoles(): void
    {
        $user = $this->createUser([Role::VIEW_ACCESS->value, Role::CONTENT_ADMIN->value, Role::DOSSIER_ADMIN->value]);

        $actual = $this->factory->make($user);

        $this->assertSame(
            ['translated:admin.user.role.read_only', 'translated:admin.user.role.decision_admin'],
            $actual->organisationRoles,
        );
        $this->assertSame(['translated:admin.user.role.content_admin'], $actual->sitewideRoles);
    }

    public function testMakeShowsOrganisationNameOnlyWhenUserHasOrganisationRole(): void
    {
        $withOrganisationRole = $this->factory->make($this->createUser([Role::VIEW_ACCESS->value, Role::TENANT_ADMIN->value]));
        $sitewideOnly = $this->factory->make($this->createUser([Role::TENANT_ADMIN->value]));

        $this->assertSame('Organisation name', $withOrganisationRole->organisationName);
        $this->assertNull($sitewideOnly->organisationName);
    }

    public function testMakeUsesTheMostRecentLoginAndEnabledStatus(): void
    {
        $user = $this->createUser([Role::VIEW_ACCESS->value]);
        $user->setEnabled(false);
        $user->addLoginActivity(new LoginActivity()->setLoginAt($expected = new CarbonImmutable('2026-01-02 03:04:05')));

        $actual = $this->factory->make($user);

        $this->assertFalse($actual->isEnabled);
        $this->assertSame($expected, $actual->lastLoginAt);
        $this->assertNull($this->factory->make($this->createUser([]))->lastLoginAt);
    }

    public function testMakeCollectionKeepsTheOrder(): void
    {
        $first = $this->createUser([Role::VIEW_ACCESS->value]);
        $first->setName('First');
        $second = $this->createUser([Role::VIEW_ACCESS->value]);
        $second->setName('Second');

        $actual = $this->factory->makeCollection([$first, $second]);

        $this->assertSame(['First', 'Second'], [$actual[0]->name, $actual[1]->name]);
    }

    /**
     * @param array<array-key, value-of<Role>> $roles
     */
    private function createUser(array $roles): User
    {
        $organisation = new Organisation();
        $organisation->setName('Organisation name');

        return new User()
            ->setName('Name')
            ->setEmail('user@example.local')
            ->setEnabled(true)
            ->setRoles($roles)
            ->setOrganisation($organisation);
    }
}
