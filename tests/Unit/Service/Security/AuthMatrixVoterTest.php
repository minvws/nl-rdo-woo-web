<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use Mockery;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Service\Security\AuthMatrixVoter;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Tests\Unit\UnitTestCase;
use stdClass;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class AuthMatrixVoterTest extends UnitTestCase
{
    public function testVoterAbstainForRegularRole(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $token = Mockery::mock(TokenInterface::class);

        $voter = new AuthMatrixVoter($authorizationMatrix);

        self::assertEquals(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, null, [Role::TENANT_ADMIN->value]));
    }

    public function testVoterGrantForAuthMatrixMatchWithoutSubject(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);
        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'read')->andReturnTrue();

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $voter = new AuthMatrixVoter($authorizationMatrix);

        self::assertEquals(VoterInterface::ACCESS_GRANTED, $voter->vote($token, null, ['AuthMatrix.dossier.read']));
    }

    public function testVoterDeniedForAuthMatrixMismatchWithoutSubject(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);
        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'delete')->andReturnFalse();

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $voter = new AuthMatrixVoter($authorizationMatrix);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, null, ['AuthMatrix.dossier.delete']));
    }

    public function testVoterDeniedForInvalidFormat(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $voter = new AuthMatrixVoter($authorizationMatrix);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, null, ['AuthMatrix.dossier']));
    }

    public function testAbstainForUnknownSubject(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);

        self::assertEquals(VoterInterface::ACCESS_ABSTAIN, $voter->vote($token, new stdClass(), ['AuthMatrix.dossier.read']));
    }

    public function testAccessGrantedForValidSubject(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'read')->andReturnTrue();
        $authorizationMatrix->expects('hasFilter')->with('dossier', 'read', AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS)->andReturnTrue();

        $organisation = Mockery::mock(Organisation::class);
        $authorizationMatrix->expects('getActiveOrganisation')->andReturn($organisation);

        $subject = Mockery::mock(AbstractDossier::class);
        $subject->expects('getStatus')->times(2)->andReturn(DossierStatus::CONCEPT);
        $subject->expects('getOrganisation')->andReturn($organisation);

        self::assertEquals(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $subject, ['AuthMatrix.dossier.read']));
    }

    public function testAccessDeniedOnSubjectFromDifferentOrganisation(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'read')->andReturnTrue();

        $organisationA = Mockery::mock(Organisation::class);
        $organisationB = Mockery::mock(Organisation::class);
        $authorizationMatrix->expects('getActiveOrganisation')->andReturn($organisationB);

        $subject = Mockery::mock(AbstractDossier::class);
        $subject->expects('getOrganisation')->andReturn($organisationA);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, $subject, ['AuthMatrix.dossier.read']));
    }

    public function testAccessDeniedOnSubjectPublishedFilterMismatch(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'read')->andReturnTrue();
        $authorizationMatrix->expects('hasFilter')->with('dossier', 'read', AuthorizationMatrixFilter::PUBLISHED_DOSSIERS)->andReturnFalse();

        $subject = Mockery::mock(AbstractDossier::class);
        $subject->expects('getStatus')->andReturn(DossierStatus::PUBLISHED);

        $organisation = Mockery::mock(Organisation::class);
        $subject->expects('getOrganisation')->andReturn($organisation);
        $authorizationMatrix->expects('getActiveOrganisation')->andReturn($organisation);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, $subject, ['AuthMatrix.dossier.read']));
    }

    public function testAccessDeniedOnSubjectUnpublishedFilterMismatch(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnTrue();

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $authorizationMatrix->expects('isAuthorized')->with('dossier', 'read')->andReturnTrue();
        $authorizationMatrix->expects('hasFilter')->with('dossier', 'read', AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS)->andReturnFalse();

        $organisation = Mockery::mock(Organisation::class);
        $authorizationMatrix->expects('getActiveOrganisation')->andReturn($organisation);

        $subject = Mockery::mock(AbstractDossier::class);
        $subject->expects('getStatus')->times(2)->andReturn(DossierStatus::CONCEPT);
        $subject->expects('getOrganisation')->andReturn($organisation);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, $subject, ['AuthMatrix.dossier.read']));
    }

    public function testAccessDeniedOnSubjectIfUserIsDisabled(): void
    {
        $authorizationMatrix = Mockery::mock(AuthorizationMatrix::class);

        $user = Mockery::mock(User::class);
        $user->expects('isEnabled')->andReturnFalse();

        $voter = new AuthMatrixVoter($authorizationMatrix);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')->andReturn($user);

        $subject = Mockery::mock(AbstractDossier::class);

        self::assertEquals(VoterInterface::ACCESS_DENIED, $voter->vote($token, $subject, ['AuthMatrix.dossier.read']));
    }
}
