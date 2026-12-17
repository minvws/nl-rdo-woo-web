<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security\Authorization;

use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixException;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Shared\Service\Security\OrganisationSwitcher;
use Shared\Service\Security\User;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;

class AuthorizationMatrixTest extends UnitTestCase
{
    private Security&MockInterface $mockSecurity;
    private AuthorizationCheckerInterface $authorizationChecker;
    private OrganisationSwitcher&MockInterface $organisationSwitcher;
    private User&MockInterface $user;
    private TokenStorage $tokenStorage;
    private AuthorizationMatrix $authorizationMatrix;

    protected function setUp(): void
    {
        $this->user = Mockery::mock(User::class);

        $this->mockSecurity = Mockery::mock(Security::class);

        $this->tokenStorage = new TokenStorage();
        $voter = new RoleVoter();
        $decisionManager = new AccessDecisionManager([$voter]);
        $this->authorizationChecker = new AuthorizationChecker($this->tokenStorage, $decisionManager);

        $this->organisationSwitcher = Mockery::mock(OrganisationSwitcher::class);

        $this->authorizationMatrix = new AuthorizationMatrix(
            $this->mockSecurity,
            $this->authorizationChecker,
            $this->organisationSwitcher,
            $this->getRoles(),
        );
    }

    public function testAdminUser(): void
    {
        $this->mockSecurity->expects('getUser')->times(6)->andReturn($this->user);

        $this->setupRoles(['ROLE_ADMIN']);

        self::assertTrue($this->authorizationMatrix->isAuthorized('user', 'create'));
        self::assertTrue($this->authorizationMatrix->isAuthorized('user', 'read'));
        self::assertTrue($this->authorizationMatrix->isAuthorized('user', 'update'));
        self::assertTrue($this->authorizationMatrix->isAuthorized('user', 'delete'));

        self::assertFalse($this->authorizationMatrix->isAuthorized('user', 'something_else'));
        self::assertFalse($this->authorizationMatrix->isAuthorized('document', 'read'));
    }

    public function testRegularUser(): void
    {
        $this->mockSecurity->expects('getUser')->times(6)->andReturn($this->user);

        $this->setupRoles(['ROLE_BALIE']);

        self::assertFalse($this->authorizationMatrix->isAuthorized('user', 'create'));
        self::assertTrue($this->authorizationMatrix->isAuthorized('user', 'read'));
        self::assertFalse($this->authorizationMatrix->isAuthorized('user', 'update'));
        self::assertFalse($this->authorizationMatrix->isAuthorized('user', 'delete'));

        self::assertFalse($this->authorizationMatrix->isAuthorized('user', 'something_else'));
        self::assertTrue($this->authorizationMatrix->isAuthorized('document', 'read'));
    }

    public function testHasFilterForAdmin(): void
    {
        $this->setupRoles(['ROLE_ADMIN']);

        self::assertTrue($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::ORGANISATION_ONLY));
        self::assertFalse($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::PUBLISHED_DOSSIERS));
        self::assertTrue($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS));
    }

    public function testHasFilterForRegularUser(): void
    {
        $this->setupRoles(['ROLE_BALIE']);

        self::assertFalse($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::ORGANISATION_ONLY));
        self::assertTrue($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::PUBLISHED_DOSSIERS));
        self::assertFalse($this->authorizationMatrix->hasFilter('user', 'read', AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS));
    }

    public function testHasFilterIsFalseWithoutMatchingPermission(): void
    {
        $this->setupRoles(['ROLE_BALIE']);

        self::assertFalse($this->authorizationMatrix->hasFilter('user', 'update', AuthorizationMatrixFilter::PUBLISHED_DOSSIERS));
    }

    public function testGetActiveOrganisationReturnsTheOrganisationUsingTheOrganisationSwitcher(): void
    {
        $this->mockSecurity->expects('getUser')->andReturn($this->user);

        $this->setupRoles(['ROLE_BALIE']);

        $organisation = Mockery::mock(Organisation::class);

        $this->organisationSwitcher->expects('getActiveOrganisation')->with($this->user)->andReturn($organisation);

        self::assertEquals(
            $organisation,
            $this->authorizationMatrix->getActiveOrganisation(),
        );
    }

    public function testGetActiveOrganisationThrowsExceptionWhenThereIsNoUser(): void
    {
        $mockSecurity = Mockery::mock(Security::class);
        $mockSecurity->expects('getUser')->andReturnNull();

        $authorizationMatrix = new AuthorizationMatrix(
            $mockSecurity,
            $this->authorizationChecker,
            $this->organisationSwitcher,
            $this->getRoles(),
        );

        $this->expectExceptionObject(AuthorizationMatrixException::forNoActiveUser());

        $authorizationMatrix->getActiveOrganisation();
    }

    /**
     * @return array<string, array<string, list<string>>>
     */
    protected function getRoles(): array
    {
        return [
            'ROLE_ADMIN' => [
                'user.create' => ['organisation_only', 'unpublished_dossiers'],
                'user.read' => ['organisation_only', 'unpublished_dossiers'],
                'user.update' => ['organisation_only', 'unpublished_dossiers'],
                'user.delete' => ['organisation_only', 'unpublished_dossiers'],
            ],
            'ROLE_BALIE' => [
                'user.read' => ['published_dossiers'],
                'document.read' => ['unpublished_dossiers'],
            ],
        ];
    }

    /**
     * @param array<array-key, string> $roles
     */
    private function setupRoles(array $roles): void
    {
        $this->tokenStorage->setToken(new UsernamePasswordToken($this->user, 'main', $roles));
    }
}
