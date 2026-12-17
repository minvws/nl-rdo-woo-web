<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Service\Security\OrganisationSwitcher;
use Shared\Service\Security\User;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;

class OrganisationSwitcherTest extends UnitTestCase
{
    private User&MockInterface $user;
    private OrganisationRepository&MockInterface $organisationRepository;
    private RequestStack&MockInterface $requestStack;
    private AuthorizationCheckerInterface&MockInterface $authorizationChecker;
    private OrganisationSwitcher $organisationSwitcher;
    private Session&MockInterface $session;

    protected function setUp(): void
    {
        $this->user = Mockery::mock(User::class);
        $this->organisationRepository = Mockery::mock(OrganisationRepository::class);
        $this->session = Mockery::mock(Session::class);
        $this->requestStack = Mockery::mock(RequestStack::class);
        $this->authorizationChecker = Mockery::mock(AuthorizationCheckerInterface::class);

        $this->organisationSwitcher = new OrganisationSwitcher(
            $this->organisationRepository,
            $this->requestStack,
            $this->authorizationChecker,
        );
    }

    public function testGetActiveOrganisationReturnsUserOrganisationForNormalUsers(): void
    {
        $organisation = Mockery::mock(Organisation::class);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnFalse();
        $this->user->expects('getOrganisation')->andReturn($organisation);

        self::assertEquals(
            $organisation,
            $this->organisationSwitcher->getActiveOrganisation($this->user),
        );
    }

    public function testGetActiveOrganisationReturnsAndStoresDefaultOrganisationForTenantAdminWithoutSession(): void
    {
        $this->requestStack->expects('getSession')->andReturns($this->session);

        $uuid = Uuid::v6();

        $organisationA = new Organisation($uuid);
        $organisationB = Mockery::mock(Organisation::class);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->times(2)->andReturnTrue();
        $this->organisationRepository->expects('getAllSortedByName')->andReturn([$organisationA, $organisationB]);

        $this->session->expects('has')->with('organisation')->andReturnFalse();
        $this->session->expects('set')->with('organisation', $uuid->toRfc4122());

        self::assertEquals(
            $organisationA,
            $this->organisationSwitcher->getActiveOrganisation($this->user),
        );
    }

    public function testGetActiveOrganisationReturnsStoredOrganisationForTenantAdminFromSession(): void
    {
        $this->requestStack->expects('getSession')->andReturns($this->session);

        $uuid = Uuid::v6();

        $organisation = Mockery::mock(Organisation::class);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnTrue();

        $this->session->expects('has')->with('organisation')->andReturnTrue();
        $this->session->expects('get')->with('organisation')->andReturn($uuid->toRfc4122());

        $this->organisationRepository->expects('find')->with(Mockery::on(
            static fn (Uuid $queryUuid) => $queryUuid->toRfc4122() === $uuid->toRfc4122(),
        ))->andReturn($organisation);

        self::assertEquals(
            $organisation,
            $this->organisationSwitcher->getActiveOrganisation($this->user),
        );
    }

    public function testGetActiveOrganisationReturnsDefaultOrganisationWhenOrganisationFromSessionCannotBeFound(): void
    {
        $this->requestStack->expects('getSession')->andReturns($this->session);

        $uuid = Uuid::v6();

        $this->authorizationChecker->expects('isGranted')->times(2)->with('AuthMatrix.organisation.switch')->andReturnTrue();

        $organisationA = Mockery::mock(Organisation::class);
        $organisationB = Mockery::mock(Organisation::class);
        $this->organisationRepository->expects('getAllSortedByName')->andReturn([$organisationA, $organisationB]);

        $this->session->expects('has')->with('organisation')->andReturnTrue();
        $this->session->expects('get')->with('organisation')->andReturn($uuid->toRfc4122());

        $this->organisationRepository->expects('find')->with(Mockery::on(
            static fn (Uuid $queryUuid) => $queryUuid->toRfc4122() === $uuid->toRfc4122(),
        ))->andReturnNull();

        self::assertEquals(
            $organisationA,
            $this->organisationSwitcher->getActiveOrganisation($this->user),
        );
    }

    public function testGetActiveOrganisationThrowsExceptionWhenFallbackToDefaultOrganisationFails(): void
    {
        $this->requestStack->expects('getSession')->andReturns($this->session);

        $uuid = Uuid::v6();

        $this->authorizationChecker->expects('isGranted')->times(2)->with('AuthMatrix.organisation.switch')->andReturnTrue();

        $this->session->expects('has')->with('organisation')->andReturnTrue();
        $this->session->expects('get')->with('organisation')->andReturn($uuid->toRfc4122());

        $this->organisationRepository->expects('getAllSortedByName')->andReturn([]);

        $this->organisationRepository->expects('find')->with(Mockery::on(
            static fn (Uuid $queryUuid) => $queryUuid->toRfc4122() === $uuid->toRfc4122(),
        ))->andReturnNull();

        $this->expectException(RuntimeException::class);

        $this->organisationSwitcher->getActiveOrganisation($this->user);
    }

    public function testGetOrganisationsReturnsOnlyTheUserOrganisationForNormalUsers(): void
    {
        $organisation = Mockery::mock(Organisation::class);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnFalse();
        $this->user->expects('getOrganisation')->andReturn($organisation);

        self::assertEquals(
            [$organisation],
            $this->organisationSwitcher->getOrganisations($this->user),
        );
    }

    public function testGetOrganisationsReturnsAllOrganisationsForTenantAdmins(): void
    {
        $organisationA = Mockery::mock(Organisation::class);
        $organisationB = Mockery::mock(Organisation::class);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnTrue();
        $this->organisationRepository->expects('getAllSortedByName')->andReturn([$organisationA, $organisationB]);

        self::assertEquals(
            [$organisationA, $organisationB],
            $this->organisationSwitcher->getOrganisations($this->user),
        );
    }

    public function testSwitchToOrganisationIsDeniedForNormalUsers(): void
    {
        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnFalse();

        $organisation = Mockery::mock(Organisation::class);

        $this->expectException(AccessDeniedException::class);

        $this->organisationSwitcher->switchToOrganisation($this->user, $organisation);
    }

    public function testSwitchToOrganisationIsAppliedForTenantAdmins(): void
    {
        $this->requestStack->expects('getSession')->andReturns($this->session);

        $uuid = Uuid::v6();
        $organisation = new Organisation($uuid);

        $this->authorizationChecker->expects('isGranted')->with('AuthMatrix.organisation.switch')->andReturnTrue();
        $this->session->expects('set')->with('organisation', $uuid->toRfc4122());

        $this->organisationSwitcher->switchToOrganisation($this->user, $organisation);
    }
}
