<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Service\Security;

use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserFilter;
use Shared\Service\Security\UserRepository;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\UserFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;
use Webmozart\Assert\Assert;

use function array_map;

final class UserRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    private UserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = self::fromContainer(UserRepository::class);
    }

    public function testFindByFilterWithOrganisationReturnsOnlyUsersWithOrganisationRolesInThatOrganisation(): void
    {
        $organisation = OrganisationFactory::createOne();
        $other = OrganisationFactory::createOne();

        $organisationAdmin = UserFactory::createOne(['roles' => [Role::ORGANISATION_ADMIN->value], 'organisation' => $organisation]);
        $mixed = UserFactory::createOne(['roles' => [Role::TENANT_ADMIN->value, Role::VIEW_ACCESS->value], 'organisation' => $organisation]);
        UserFactory::createOne(['roles' => [Role::CONTENT_ADMIN->value], 'organisation' => $organisation]);
        UserFactory::createOne(['roles' => [Role::ORGANISATION_ADMIN->value], 'organisation' => $other]);

        $result = $this->userRepository
            ->findByFilterQuery(new UserFilter(organisation: $organisation))
            ->getResult();
        Assert::isArray($result);
        Assert::allIsInstanceOf($result, User::class);

        $this->assertEqualsCanonicalizing(
            [$organisationAdmin->getId(), $mixed->getId()],
            array_map(static fn (User $user) => $user->getId(), $result),
        );
    }

    public function testFindByFilterWithOnlySitewideRolesExcludesUsersWithOrganisationRoles(): void
    {
        $sitewide = UserFactory::createOne(['roles' => [Role::TENANT_ADMIN->value, Role::CONTENT_ADMIN->value]]);
        UserFactory::createOne(['roles' => [Role::TENANT_ADMIN->value, Role::VIEW_ACCESS->value]]);
        UserFactory::createOne(['roles' => [Role::DOSSIER_ADMIN->value]]);

        $result = $this->userRepository
            ->findByFilterQuery(new UserFilter(onlySitewideRoles: true))
            ->getResult();
        Assert::isArray($result);
        Assert::allIsInstanceOf($result, User::class);

        $this->assertSame([$sitewide->getId()], array_map(static fn (User $user) => $user->getId(), $result));
    }

    public function testFindByFilterSearchesNameAndEmailCaseInsensitively(): void
    {
        $byName = UserFactory::createOne(['name' => 'Jantje Smit', 'email' => 'a@example.local']);
        $byEmail = UserFactory::createOne(['name' => 'Piet', 'email' => 'jantje.x@example.local']);
        UserFactory::createOne(['name' => 'Kees', 'email' => 'k@example.local']);

        $result = $this->userRepository
            ->findByFilterQuery(new UserFilter(search: 'JANTJE'))
            ->getResult();
        Assert::isArray($result);
        Assert::allIsInstanceOf($result, User::class);

        $this->assertEqualsCanonicalizing(
            [$byName->getId(), $byEmail->getId()],
            array_map(static fn (User $user) => $user->getId(), $result),
        );
    }

    public function testFindByFilterFiltersOnRoleAndStatus(): void
    {
        $match = UserFactory::createOne(['roles' => [Role::DOSSIER_ADMIN->value], 'enabled' => false]);
        UserFactory::createOne(['roles' => [Role::DOSSIER_ADMIN->value], 'enabled' => true]);
        UserFactory::createOne(['roles' => [Role::VIEW_ACCESS->value], 'enabled' => false]);

        $result = $this->userRepository
            ->findByFilterQuery(new UserFilter(role: Role::DOSSIER_ADMIN->value, isEnabled: false))
            ->getResult();
        Assert::isArray($result);
        Assert::allIsInstanceOf($result, User::class);

        $this->assertSame([$match->getId()], array_map(static fn (User $user) => $user->getId(), $result));
    }
}
